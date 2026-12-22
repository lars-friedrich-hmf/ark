<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Source;
use Database\Seeders\DevelopmentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReaderTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_installation_explains_what_is_missing(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Wissen durchsuchen')
            ->assertSee('Noch keine Inhalte freigegeben.');

        $this->get('/suche?q=Kartoffeln')->assertOk()->assertSee('Noch keine Inhalte freigegeben.');
        $this->get('/bibliothek')->assertOk()->assertSee('Noch keine Inhalte freigegeben.');
    }

    public function test_reader_finds_kartoffeln_and_opens_the_article(): void
    {
        $this->seed(DevelopmentSeeder::class);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Noch keine Inhalte freigegeben.')
            ->assertSee('Vorräte')
            ->assertSee('Kartoffeln richtig lagern');

        $this->get('/suche?q=Kartoffeln')
            ->assertOk()
            ->assertSee('value="Kartoffeln"', false)
            ->assertSee('Kartoffeln richtig lagern')
            ->assertSee('<mark>Kartoffeln</mark>', false)
            ->assertSee('ARK Beispielwissen')
            ->assertSee('Stand 2026-12')
            ->assertSee('/artikel/kartoffeln-richtig-lagern');

        $this->get('/artikel/kartoffeln-richtig-lagern')
            ->assertOk()
            ->assertSee('Kartoffeln richtig lagern')
            ->assertSee('ARK Beispielwissen')
            ->assertSee('id="der-richtige-ort"', false)
            ->assertSee('src="/samples/kartoffelkiste.svg"', false)
            ->assertSee('href="/artikel/trinkwasser-sicher-aufbewahren"', false);
    }

    public function test_search_handles_umlauts_case_and_multiple_terms(): void
    {
        $this->seed(DevelopmentSeeder::class);

        $this->get('/suche?q=äpfel')->assertSee('Kartoffeln richtig lagern');
        $this->get('/suche?q=ÄPFEL')->assertSee('Kartoffeln richtig lagern');
        $this->get('/suche?q=kartoffeln+keller')->assertSee('/artikel/kartoffeln-richtig-lagern');
        $this->get('/suche?q=kartoffeln+kanister')->assertDontSee('/artikel/kartoffeln-richtig-lagern');
    }

    public function test_search_without_hits_differs_from_empty_library(): void
    {
        $this->seed(DevelopmentSeeder::class);

        $this->get('/suche?q=Raumschiff')
            ->assertOk()
            ->assertSee('Zu deiner Suche gibt es keine Treffer. Probiere einen kürzeren Begriff.')
            ->assertDontSee('Noch keine Inhalte freigegeben.');
    }

    public function test_like_wildcards_in_the_query_are_taken_literally(): void
    {
        $this->seed(DevelopmentSeeder::class);

        $this->get('/suche?q=%25')->assertOk()->assertSee('keine Treffer');
        $this->get('/suche?q=_')->assertOk()->assertSee('keine Treffer');
    }

    public function test_search_query_is_escaped_in_the_output(): void
    {
        $this->seed(DevelopmentSeeder::class);

        $this->get('/suche?q='.urlencode('<script>alert(1)</script>'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_unpublished_article_is_invisible_to_readers(): void
    {
        $this->seed(DevelopmentSeeder::class);
        $word = DevelopmentSeeder::HIDDEN_SEARCH_WORD;

        $this->assertDatabaseHas('articles', ['slug' => 'entwurf-notstrom-planen', 'is_published' => false]);

        foreach (['/suche?q='.$word, '/suche?q=Entwurf', '/suche?q=Notstrom'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('keine Treffer')
                ->assertDontSee('Notstrom planen')
                ->assertDontSee('entwurf-notstrom-planen');
        }

        $this->get('/artikel/entwurf-notstrom-planen')->assertNotFound()->assertDontSee($word);

        // Neither the topic of the draft nor its title may leak through overview pages.
        $this->get('/')->assertDontSee('Notstrom')->assertDontSee('Energie');
        $this->get('/bibliothek')->assertDontSee('Notstrom')->assertDontSee('Energie');
        $this->get('/bibliothek?thema=Energie')->assertOk()->assertDontSee('Notstrom');
    }

    public function test_articles_of_an_unpublished_source_are_invisible(): void
    {
        $source = Source::factory()->unpublished()->create(['title' => 'Verborgene Quelle']);
        Article::factory()->for($source)->create(['slug' => 'geheim', 'title' => 'Geheimtitel', 'topic' => 'Geheimthema']);

        $this->get('/suche?q=Geheimtitel')->assertDontSee('Geheimtitel</span>', false)->assertDontSee('/artikel/geheim');
        $this->get('/artikel/geheim')->assertNotFound();
        $this->get('/')->assertDontSee('Geheimthema')->assertSee('Noch keine Inhalte freigegeben.');
        $this->get('/bibliothek')->assertDontSee('Verborgene Quelle');
    }

    public function test_search_can_be_filtered_by_source_and_language(): void
    {
        $german = Source::factory()->create(['title' => 'Deutsche Quelle']);
        $english = Source::factory()->create(['title' => 'English Source', 'language' => 'en']);
        Article::factory()->for($german)->create(['slug' => 'filter-de', 'title' => 'Filter Kompass']);
        Article::factory()->for($english)->create(['slug' => 'filter-en', 'title' => 'Filter Compass', 'language' => 'en']);

        $this->get('/suche?q=filter')->assertSee('/artikel/filter-de')->assertSee('/artikel/filter-en');
        $this->get('/suche?q=filter&quelle='.$english->id)->assertDontSee('/artikel/filter-de')->assertSee('/artikel/filter-en');
        $this->get('/suche?q=filter&sprache=de')->assertSee('/artikel/filter-de')->assertDontSee('/artikel/filter-en');
        $this->get('/suche?q=kompass&sprache=en')->assertSee('Mit diesen Filtern gibt es keine Treffer.');
    }

    public function test_public_pages_reference_no_external_resources(): void
    {
        $this->seed(DevelopmentSeeder::class);

        foreach (['/', '/suche?q=Kartoffeln', '/bibliothek', '/artikel/kartoffeln-richtig-lagern', '/gibt-es-nicht'] as $url) {
            $html = $this->get($url)->getContent();

            preg_match_all('/(?:src|href|action)="([^"]+)"/', $html, $matches);

            foreach ($matches[1] as $target) {
                $this->assertTrue(
                    str_starts_with($target, '/') && ! str_starts_with($target, '//')
                        || str_starts_with($target, '#')
                        || str_starts_with($target, config('app.url')),
                    "External reference [$target] on [$url]"
                );
            }
        }
    }

    public function test_unknown_page_shows_the_public_layout(): void
    {
        $this->get('/gibt-es-nicht')->assertNotFound()->assertSee('Seite nicht gefunden')->assertSee('Wissen durchsuchen');
    }

    public function test_there_is_no_public_registration(): void
    {
        $this->get('/register')->assertNotFound();
        $this->get('/admin/register')->assertNotFound();
        $this->post('/admin/register')->assertNotFound();
    }
}
