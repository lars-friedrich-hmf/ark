<?php

namespace Tests\Feature;

use App\Filament\Resources\Articles\Pages\CreateArticle;
use App\Filament\Resources\Articles\Pages\ListArticles;
use App\Models\Article;
use App\Models\Source;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_the_login(): void
    {
        foreach (['/admin', '/admin/articles', '/admin/articles/create', '/admin/sources'] as $url) {
            $this->get($url)->assertRedirect('/admin/login');
        }
    }

    public function test_user_without_admin_flag_is_forbidden(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin')->assertForbidden();
        $this->get('/admin/articles')->assertForbidden();
    }

    public function test_admin_flag_cannot_be_mass_assigned(): void
    {
        $user = User::create(['name' => 'A', 'email' => 'a@example.test', 'password' => 'long-enough-secret', 'is_admin' => true]);

        $this->assertFalse($user->fresh()->is_admin);
    }

    public function test_admin_can_open_the_administration(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get('/admin')->assertOk();
        $this->get('/admin/articles')->assertOk();
        $this->get('/admin/sources')->assertOk();
    }

    public function test_admin_pages_reference_no_external_resources(): void
    {
        $html = $this->get('/admin/login')->getContent();
        $this->actingAs(User::factory()->admin()->create());
        $html .= $this->get('/admin')->getContent();

        preg_match_all('/(?:src|href)="(https?:)?\/\/([^"\/]+)/', $html, $matches);

        foreach ($matches[2] as $host) {
            $this->assertSame(parse_url(config('app.url'), PHP_URL_HOST), explode(':', $host)[0], "External host [$host]");
        }
    }

    public function test_admin_can_publish_and_withdraw_an_article(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $article = Article::factory()->unpublished()->create(['slug' => 'kompass', 'title' => 'Kompass lesen']);

        auth()->logout();
        $this->get('/artikel/kompass')->assertNotFound();

        $this->actingAs(User::factory()->admin()->create());
        Livewire::test(ListArticles::class)->callTableAction('publish', $article);

        $this->assertTrue($article->fresh()->is_published);
        $this->assertNotNull($article->fresh()->published_at);

        auth()->logout();
        $this->get('/artikel/kompass')->assertOk()->assertSee('Kompass lesen');
        $this->get('/suche?q=Kompass')->assertSee('/artikel/kompass');

        $this->actingAs(User::factory()->admin()->create());
        Livewire::test(ListArticles::class)->callTableAction('unpublish', $article);

        auth()->logout();
        $this->get('/artikel/kompass')->assertNotFound();
        $this->get('/suche?q=Kompass')->assertDontSee('/artikel/kompass');
    }

    public function test_admin_creates_an_article_as_unpublished_by_default(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $source = Source::factory()->create();

        Livewire::test(CreateArticle::class)
            ->fillForm([
                'title' => 'Feuer machen',
                'slug' => 'feuer-machen',
                'source_id' => $source->id,
                'language' => 'de',
                'body' => 'Trockenes Holz sammeln.',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('articles', ['slug' => 'feuer-machen', 'is_published' => false]);
        $this->assertStringContainsString('trockenes holz', Article::firstWhere('slug', 'feuer-machen')->search_text);
    }

    public function test_the_administration_names_the_running_version(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get('/admin')->assertOk()->assertSee('Entwicklungsstand ohne Versionsangabe');

        config(['ark.version' => '1dde06e', 'ark.build_date' => '2026-12-22']);
        $this->get('/admin')->assertOk()->assertSee('ARK · Version 1dde06e vom 22.12.2026');
        $this->get('/')->assertOk()->assertDontSee('1dde06e');
    }
}
