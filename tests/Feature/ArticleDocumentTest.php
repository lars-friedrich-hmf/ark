<?php

namespace Tests\Feature;

use App\Filament\Resources\Articles\Pages\EditArticle;
use App\Models\Article;
use App\Models\Source;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ArticleDocumentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('attachments');
    }

    private function article(array $attributes = []): Article
    {
        Storage::disk('attachments')->put('anleitung.pdf', '%PDF-1.4 Testdaten');

        return Article::factory()->create($attributes + [
            'slug' => 'wasserfilter', 'title' => 'Wasserfilter warten', 'is_published' => true,
            'attachments' => ['anleitung.pdf'], 'attachment_names' => ['anleitung.pdf' => 'Bedienungsanleitung Filter X200.pdf'],
        ]);
    }

    public function test_readers_see_and_open_the_documents_of_a_published_article(): void
    {
        $this->article();

        $this->get('/artikel/wasserfilter')->assertOk()
            ->assertSee('Dokumente')
            ->assertSee('Bedienungsanleitung Filter X200.pdf')
            ->assertSee('/artikel/wasserfilter/dokument/1');

        $response = $this->get('/artikel/wasserfilter/dokument/1')->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('inline', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('Bedienungsanleitung Filter X200.pdf', $response->headers->get('Content-Disposition'));
        $this->assertSame('%PDF-1.4 Testdaten', $response->streamedContent());

        $this->get('/artikel/wasserfilter/dokument/2')->assertNotFound();
        $this->get('/artikel/wasserfilter/dokument/0')->assertNotFound();
    }

    public function test_documents_of_unpublished_articles_and_sources_are_invisible(): void
    {
        $article = $this->article(['is_published' => false]);
        $this->get('/artikel/wasserfilter/dokument/1')->assertNotFound();

        $article->update(['is_published' => true]);
        $article->source->update(['is_published' => false]);
        $this->get('/artikel/wasserfilter/dokument/1')->assertNotFound();
    }

    public function test_an_article_without_documents_shows_no_empty_section(): void
    {
        Article::factory()->create(['slug' => 'ohne', 'is_published' => true]);

        $this->get('/artikel/ohne')->assertOk()->assertDontSee('id="dokumente"', false);
    }

    public function test_the_name_of_a_document_is_found_by_the_search(): void
    {
        $this->article();

        $this->get('/suche?q=X200')->assertOk()->assertSee('/artikel/wasserfilter');
    }

    public function test_admin_attaches_a_pdf_and_other_files_are_refused(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $article = Article::factory()->create(['source_id' => Source::factory()->create()->id]);

        Livewire::test(EditArticle::class, ['record' => $article->getRouteKey()])
            ->fillForm(['attachments' => [UploadedFile::fake()->create('Handbuch Pumpe.pdf', 200, 'application/pdf')]])
            ->call('save')
            ->assertHasNoFormErrors();

        $documents = $article->refresh()->documents();
        $this->assertCount(1, $documents);
        $this->assertSame('Handbuch Pumpe.pdf', $documents[0]['name']);
        Storage::disk('attachments')->assertExists($documents[0]['path']);

        Livewire::test(EditArticle::class, ['record' => $article->getRouteKey()])
            ->fillForm(['attachments' => [UploadedFile::fake()->create('skript.html', 10, 'text/html')]])
            ->call('save')
            ->assertHasFormErrors(['attachments']);
    }

    public function test_removed_documents_and_those_of_deleted_articles_leave_no_files_behind(): void
    {
        $article = $this->article();
        Storage::disk('attachments')->put('zweite.pdf', '%PDF');
        $article->update(['attachments' => ['anleitung.pdf', 'zweite.pdf']]);

        $article->update(['attachments' => ['zweite.pdf']]);
        Storage::disk('attachments')->assertMissing('anleitung.pdf');
        Storage::disk('attachments')->assertExists('zweite.pdf');

        $article->delete();
        Storage::disk('attachments')->assertMissing('zweite.pdf');
    }

    public function test_stored_files_are_not_reachable_without_a_signed_link(): void
    {
        $this->article(['is_published' => false]);

        $this->get('/anhang/anleitung.pdf')->assertForbidden();
        $this->get('/anhang/anleitung.pdf?expires=9999999999&signature=falsch')->assertForbidden();
    }
}
