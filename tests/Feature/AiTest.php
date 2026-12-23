<?php

namespace Tests\Feature;

use App\Ai\AiClient;
use App\Ai\AiSettings;
use App\Ai\ThinkingFilter;
use App\Filament\Pages\AiSettingsPage;
use App\Models\Article;
use App\Models\Setting;
use App\Models\Source;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class AiTest extends TestCase
{
    use RefreshDatabase;

    private const URL = 'http://model.test:8080/v1';

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    private function enable(array $values = []): void
    {
        AiSettings::store(['enabled' => true, 'url' => self::URL, 'model' => 'test-model', ...$values]);
    }

    /** A streamed answer as an OpenAI-compatible server sends it. */
    private function sse(string ...$pieces): string
    {
        $events = array_map(fn (string $piece) => 'data: '.json_encode(['choices' => [['delta' => ['content' => $piece]]]]), $pieces);

        return implode("\n\n", [...$events, 'data: [DONE]'])."\n\n";
    }

    private function fakeModel(string $keywords = "de: kartoffeln lagern\nen: potato storage", ?string $answer = null): void
    {
        $answer ??= $this->sse('Kühl und ', 'dunkel lagern [1].');

        Http::fake([
            'model.test:8080/v1/models' => Http::response(['data' => [['id' => 'test-model'], ['id' => 'other']]]),
            'model.test:8080/v1/chat/completions' => fn (Request $request) => $request['stream']
                ? Http::response($answer, 200, ['Content-Type' => 'text/event-stream'])
                : Http::response(['choices' => [['message' => ['content' => $keywords]]]]),
        ]);
    }

    private function article(array $attributes = []): Article
    {
        return Article::factory()->create([
            'slug' => 'kartoffeln-lagern',
            'title' => 'Kartoffeln lagern',
            'excerpt' => 'So bleiben Kartoffeln lange haltbar.',
            'body' => "Kartoffeln lagern am besten kühl, dunkel und trocken bei vier bis acht Grad im Keller.\n\nÄpfel gehören nicht daneben, weil sie die Kartoffeln schneller keimen lassen.",
            ...$attributes,
        ]);
    }

    /** @return list<array{event: string, data: mixed}> */
    private function events(string $stream): array
    {
        preg_match_all('/event: (\w+)\ndata: (.*)\n\n/', $stream, $matches, PREG_SET_ORDER);

        return array_map(fn (array $match) => ['event' => $match[1], 'data' => json_decode($match[2], true)], $matches);
    }

    public function test_without_configuration_there_is_no_button_and_no_page(): void
    {
        $this->article();

        $this->get('/')->assertOk()->assertDontSee('data-ai-button', false);
        $this->get('/suche?q=kartoffeln')->assertOk()->assertDontSee(__('ark.ai.ask'));
        $this->get('/ki?q=kartoffeln')->assertNotFound();
        $this->get('/ki/antwort?q=kartoffeln')->assertNotFound();
        $this->getJson('/ki/status')->assertOk()->assertExactJson(['available' => false]);

        Http::assertNothingSent();
    }

    public function test_pages_never_wait_for_the_model_and_show_the_button_disabled_until_it_answered(): void
    {
        $this->enable();
        $this->article();
        Http::fake(['model.test:8080/v1/models' => Http::response(['data' => []])]);

        $this->get('/')->assertOk()->assertSee('data-ai-button', false)->assertSee('disabled title=', false);
        Http::assertNothingSent();

        $this->getJson('/ki/status')->assertExactJson(['available' => true]);

        $html = $this->get('/suche?q=kartoffeln')->assertOk()->assertSee(__('ark.ai.ask'))->getContent();
        $this->assertStringNotContainsString('disabled title=', $html);
        $this->assertStringContainsString('formaction="'.route('ai.show').'"', $html);

        // The answer is believed for a short while instead of asking for every page.
        $this->getJson('/ki/status');
        Http::assertSentCount(1);
    }

    public function test_an_unreachable_model_keeps_the_button_disabled_and_the_search_working(): void
    {
        $this->enable();
        $this->article();
        Http::fake(fn () => throw new ConnectionException('offline'));

        $this->getJson('/ki/status')->assertExactJson(['available' => false]);
        $this->get('/suche?q=kartoffeln')->assertOk()->assertSee('Kartoffeln lagern')->assertSee('disabled title=', false);
    }

    public function test_question_page_needs_a_question(): void
    {
        $this->enable();

        $this->get('/ki')->assertRedirect(route('search'));
        $this->get('/ki?q=Wie+lagere+ich+Kartoffeln%3F')->assertOk()
            ->assertSee('Wie lagere ich Kartoffeln?')
            ->assertSee('ki\/antwort?q=', false)
            // Passages open in a new tab, so the answer stays where it is.
            ->assertSee('target="_blank" rel="noopener"', false);
    }

    public function test_answer_is_streamed_with_passages_from_released_sources(): void
    {
        $this->enable(['instructions' => 'Sprich den Leser mit du an.', 'extra' => '{"enable_thinking": false, "messages": "ignored"}']);
        $this->article();
        $this->fakeModel();

        $response = $this->get('/ki/antwort?q=Wie+lagere+ich+Kartoffeln%3F')->assertOk();
        $this->assertStringStartsWith('text/event-stream', $response->headers->get('Content-Type'));
        $this->assertSame('no', $response->headers->get('X-Accel-Buffering'));

        $events = $this->events($response->streamedContent());

        $this->assertSame(['stage', 'sources', 'stage', 'delta', 'delta', 'done'], array_column($events, 'event'));
        $this->assertSame([['number' => 1, 'title' => 'Kartoffeln lagern', 'source' => Source::first()->title, 'url' => route('articles.show', 'kartoffeln-lagern')]], $events[1]['data']);
        $this->assertSame('Kühl und dunkel lagern [1].', $events[3]['data'].$events[4]['data']);

        Http::assertSent(function (Request $request): bool {
            if (! $request['stream']) {
                return true;
            }

            $this->assertSame('test-model', $request['model']);
            $this->assertFalse($request['enable_thinking']);
            $this->assertIsArray($request['messages']);
            $this->assertStringContainsString('Sprich den Leser mit du an.', $request['messages'][0]['content']);
            $this->assertStringContainsString('[1] Kartoffeln lagern', $request['messages'][1]['content']);
            $this->assertStringContainsString('vier bis acht Grad', $request['messages'][1]['content']);
            $this->assertStringContainsString('Frage: Wie lagere ich Kartoffeln?', $request['messages'][1]['content']);

            return true;
        });
    }

    public function test_unreleased_content_never_reaches_the_model(): void
    {
        $this->enable();
        $this->article(['slug' => 'geheim', 'title' => 'Kartoffeln lagern geheim', 'body' => 'Kartoffeln lagern im Versteck hinter dem Regal.', 'is_published' => false]);
        Article::factory()->for(Source::factory()->unpublished())->create(['title' => 'Kartoffeln lagern intern', 'body' => 'Kartoffeln lagern laut interner Liste.']);
        $this->fakeModel();

        $events = $this->events($this->get('/ki/antwort?q=Kartoffeln+lagern')->streamedContent());

        $this->assertSame([], $events[1]['data']);
        Http::assertSent(function (Request $request): bool {
            $this->assertStringNotContainsString('Versteck', $request->body());
            $this->assertStringNotContainsString('interner Liste', $request->body());

            return true;
        });
    }

    public function test_passages_come_from_archives_too_and_a_missing_archive_does_not_stop_the_answer(): void
    {
        $book = 'beispielwiki_de_garten_mini_2026-10';
        $fixture = fn (string $name) => file_get_contents(base_path('tests/Fixtures/kiwix/'.$name));

        $this->enable();
        Source::factory()->archive($book)->create(['slug' => 'garten', 'title' => 'Beispielwiki Garten']);
        Source::factory()->archive('offline_de_all_2026-10')->create(['slug' => 'offline', 'title' => 'Nicht erreichbar']);
        $this->fakeModel(keywords: "de: kompost\nen: compost");
        Http::fake([
            'kiwix.test/search?books.name=offline*' => Http::response('', 500),
            'kiwix.test/search*' => Http::response($fixture('search.xml'), 200, ['Content-Type' => 'application/rss+xml']),
            'kiwix.test/content/'.$book.'/Kompost' => Http::response($fixture('article.html'), 200, ['Content-Type' => 'text/html']),
            'kiwix.test/content/*' => Http::response('', 404),
        ]);

        $events = $this->events($this->get('/ki/antwort?q=Was+ist+Kompost%3F')->streamedContent());

        $this->assertSame('done', end($events)['event']);
        $this->assertSame('Kompost', $events[1]['data'][0]['title']);
        $this->assertSame(route('archive.show', ['source' => 'garten', 'path' => 'Kompost']), $events[1]['data'][0]['url']);
        $this->assertLessThanOrEqual(2, count($events[1]['data']));

        Http::assertSent(function (Request $request): bool {
            if ($request['stream'] ?? false) {
                $context = $request['messages'][1]['content'];
                $this->assertStringContainsString('Ein Kompost verwandelt Abfälle in Erde.', $context);
                foreach (['<', 'Steckbrief', 'versteckt', 'alert', 'Bearbeiten', 'Lizenz CC'] as $noise) {
                    $this->assertStringNotContainsString($noise, $context);
                }
            }

            return true;
        });
    }

    public function test_without_keywords_from_the_model_the_question_itself_is_searched(): void
    {
        $this->enable();
        $this->article();
        $this->fakeModel(keywords: 'Gern helfe ich dir weiter!');

        $events = $this->events($this->get('/ki/antwort?q=Wie+kann+ich+Kartoffeln+lagern%3F')->streamedContent());

        $this->assertSame('Kartoffeln lagern', $events[1]['data'][0]['title']);
    }

    public function test_deliberation_of_the_model_is_not_shown(): void
    {
        $this->enable();
        $this->fakeModel(answer: $this->sse('<thi', 'nk>Der Nutzer fragt', ' etwas.</th', 'ink>Rund 150 ', 'Millionen Kilometer.'));

        $events = $this->events($this->get('/ki/antwort?q=Abstand+Sonne+Erde')->streamedContent());
        $text = implode('', array_column(array_filter($events, fn (array $event) => $event['event'] === 'delta'), 'data'));

        $this->assertSame('Rund 150 Millionen Kilometer.', $text);
        $this->assertSame('done', end($events)['event']);

        $filter = new ThinkingFilter;
        $this->assertSame('a < b', $filter->push('a <').$filter->push(' b').$filter->finish());
    }

    public function test_a_model_that_stops_answering_is_reported_and_forgotten(): void
    {
        $this->enable();
        $this->article();
        Cache::put(AiClient::AVAILABILITY_KEY, true, 60);
        Http::fake(['model.test:8080/v1/chat/completions' => Http::response('busy', 503)]);

        $events = $this->events($this->get('/ki/antwort?q=Kartoffeln+lagern')->streamedContent());

        $this->assertSame(['event' => 'failed', 'data' => 'unavailable'], end($events));
        $this->assertFalse(app(AiClient::class)->wasAvailable());
    }

    public function test_questions_are_limited_per_minute(): void
    {
        $this->enable();
        $this->fakeModel();

        for ($i = 0; $i < 10; $i++) {
            $this->get('/ki/antwort?q=test')->assertOk();
        }

        $this->get('/ki/antwort?q=test')->assertStatus(429);
    }

    public function test_settings_page_is_for_administrators_only(): void
    {
        $this->get('/admin/ki')->assertRedirect('/admin/login');

        $this->actingAs(User::factory()->create());
        $this->get('/admin/ki')->assertForbidden();

        $this->actingAs(User::factory()->admin()->create());
        $this->get('/admin/ki')->assertOk()->assertSee(__('ark.admin.ai.title'));
    }

    public function test_administrator_saves_settings_and_the_key_stays_on_the_server(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(AiSettingsPage::class)
            ->fillForm(['enabled' => true, 'url' => 'http://192.168.1.50:8080/v1/', 'model' => ' test-model ', 'api_key' => 'secret-key', 'extra' => '{"top_p": 0.9}', 'passages' => 4])
            ->call('save')
            ->assertHasNoFormErrors();

        $settings = AiSettings::load();
        $this->assertTrue($settings->isConfigured());
        $this->assertSame('http://192.168.1.50:8080/v1', $settings->url);
        $this->assertSame('test-model', $settings->model);
        $this->assertSame('secret-key', $settings->apiKey);
        $this->assertSame(['top_p' => 0.9], $settings->extra);
        $this->assertSame(4, $settings->passages);
        $this->assertStringNotContainsString('secret-key', (string) Setting::find('ai.api_key')->value);

        // Saving again without typing a key keeps it. It is not part of the page.
        $this->get('/admin/ki')->assertOk()->assertDontSee('secret-key');
        Livewire::test(AiSettingsPage::class)->fillForm(['model' => 'other'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('secret-key', AiSettings::load()->apiKey);

        Livewire::test(AiSettingsPage::class)->fillForm(['remove_api_key' => true])->call('save');
        $this->assertFalse(AiSettings::load()->hasApiKey());
    }

    public function test_settings_are_validated(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(AiSettingsPage::class)
            ->fillForm(['enabled' => true, 'url' => 'ftp://example.test', 'model' => '', 'extra' => '[1, 2]', 'temperature' => 5])
            ->call('save')
            ->assertHasFormErrors(['url', 'model', 'extra', 'temperature']);

        $this->assertFalse(AiSettings::load()->enabled);
    }

    public function test_connection_check_lists_the_models_and_sends_the_key(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->fakeModel();

        Livewire::test(AiSettingsPage::class)
            ->fillForm(['enabled' => true, 'url' => self::URL, 'model' => 'missing', 'api_key' => 'secret-key'])
            ->call('test')
            ->assertNotified(__('ark.admin.ai.test_ok'));

        Http::assertSent(fn (Request $request) => $request->url() === self::URL.'/models' && $request->hasHeader('Authorization', 'Bearer secret-key'));

        Http::fake(fn () => throw new ConnectionException('offline'));
        Livewire::test(AiSettingsPage::class)->call('test')->assertNotified(__('ark.admin.ai.test_failed'));
    }
}
