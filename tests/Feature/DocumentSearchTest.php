<?php

namespace Tests\Feature;

use App\Ai\AiSettings;
use App\Documents\DocumentIndex;
use App\Documents\DocumentIndexer;
use App\Documents\PdfText;
use App\Documents\PdfTextMissing;
use App\Filament\Resources\Sources\Pages\ListSources;
use App\Jobs\IndexDocuments;
use App\Kiwix\ZimDirectory;
use App\Models\Article;
use App\Models\Source;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class DocumentSearchTest extends TestCase
{
    use RefreshDatabase;

    private const BOOK = 'beispiel_en_handbuch_2026-10';

    private string $zimPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->zimPath = storage_path('framework/testing/zim-'.uniqid());
        File::ensureDirectoryExists($this->zimPath);
        config(['ark.zim_path' => $this->zimPath]);
        Http::preventStrayRequests();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->zimPath);

        parent::tearDown();
    }

    /** Stands in for pdftotext: the "file" holds its pages, separated by a form feed. */
    private function fakePdfText(): void
    {
        $this->app->bind(PdfText::class, fn () => new class extends PdfText
        {
            public function pages(string $file): array
            {
                return explode("\f", (string) file_get_contents($file));
            }
        });
    }

    /**
     * Writes the table of contents of a ZIM file as the format describes it. Content is left out.
     *
     * @param  list<array{0: string, 1: string, 2: string}>  $entries  namespace, path, type ("redirect" for a redirect)
     */
    private function zim(array $entries): string
    {
        $types = array_values(array_unique(array_filter(array_column($entries, 2), fn (string $type) => $type !== 'redirect')));
        $mimeList = implode("\0", $types)."\0\0";
        $pointersAt = 80 + strlen($mimeList);
        $at = $pointersAt + count($entries) * 8;
        $pointers = '';
        $body = '';

        foreach ($entries as [$namespace, $path, $type]) {
            $pointers .= pack('P', $at + strlen($body));
            $body .= $type === 'redirect'
                ? pack('vCaVV', 0xFFFF, 0, $namespace, 0, 0)
                : pack('vCaVVV', array_search($type, $types, true), 0, $namespace, 0, 0, 0);
            $body .= $path."\0".($type === 'application/pdf' ? '' : 'Titel von '.$path)."\0";
        }

        $header = pack('VvvA16VVPPPPVVP', 0x044D495A, 6, 1, 'uuid', count($entries), 0, $pointersAt, 0, 0, 80, 0, 0xFFFFFFFF, 0);
        $file = $this->zimPath.'/'.self::BOOK.'.zim';
        file_put_contents($file, $header.$mimeList.$pointers.$body);

        return $file;
    }

    private function archive(): Source
    {
        $this->zim([
            ['C', 'files/Wasser Handbuch.pdf', 'application/pdf'],
            ['C', 'files/Kaputt.pdf', 'application/pdf'],
            ['C', 'home', 'text/html'],
            ['C', 'alt', 'redirect'],
            ['M', 'Title', 'text/plain'],
        ]);

        Http::fake([
            'kiwix.test/content/'.self::BOOK.'/files/Wasser%20Handbuch.pdf' => fn () => Http::response("Titelblatt\fTo disinfect water with chlorine add two drops of bleach per litre and wait thirty minutes.\f\fBoiling water for one minute kills most germs and makes it safe to drink.", 200, ['Content-Type' => 'application/pdf']),
            'kiwix.test/content/'.self::BOOK.'/files/Kaputt.pdf' => Http::response('', 404),
            'kiwix.test/search*' => Http::response('', 400),
        ]);

        return Source::factory()->archive(self::BOOK)->create(['slug' => 'handbuch', 'title' => 'Handbücher', 'language' => 'en']);
    }

    public function test_table_of_contents_of_an_archive_is_read_without_its_content(): void
    {
        $file = $this->zim([
            ['C', 'files/a.pdf', 'application/pdf'],
            ['C', 'home', 'text/html'],
            ['C', 'alt', 'redirect'],
            ['M', 'Counter', 'text/plain'],
        ]);

        $this->assertSame([
            ['path' => 'files/a.pdf', 'title' => 'files/a.pdf', 'type' => 'application/pdf'],
            ['path' => 'home', 'title' => 'Titel von home', 'type' => 'text/html'],
        ], iterator_to_array(ZimDirectory::entries($file), false));

        $this->assertSame(['application/pdf', 'text/html', 'text/plain'], ZimDirectory::types($file));

        file_put_contents($file, 'kein Archiv');
        $this->expectException(\RuntimeException::class);
        iterator_to_array(ZimDirectory::entries($file));
    }

    public function test_pages_of_pdf_documents_in_an_archive_are_found_with_their_page_number(): void
    {
        $this->fakePdfText();
        $source = $this->archive();

        app(DocumentIndexer::class)->run($source);

        $source->refresh();
        $this->assertSame([DocumentIndexer::DONE, self::BOOK, 1, 4, 2], [$source->pdf_status, $source->pdf_indexed_book, $source->pdf_documents, $source->pdf_pages, $source->pdf_text_pages]);

        $this->get('/suche?q=chlorine')->assertOk()
            ->assertSee('Wasser Handbuch · Seite 2')
            ->assertSee('/original/handbuch/files/Wasser%20Handbuch.pdf#page=2', false)
            ->assertSee('<mark>chlorine</mark>', false);

        // Every word has to be on the page. Other forms of an English word count ("boil" finds "Boiling").
        $this->get('/suche?q=boil+germs')->assertSee('Wasser Handbuch · Seite 4');
        $this->get('/suche?q=chlorine+germs')->assertDontSee('Wasser Handbuch');
        $this->get('/suche?q=chlorine&sprache=de')->assertDontSee('Wasser Handbuch');

        // Reading again replaces the pages instead of doubling them.
        app(DocumentIndexer::class)->run($source);
        $this->assertSame(2, app(DocumentIndex::class)->search($source->id, ['water'], 0, 10)['total']);
    }

    public function test_an_unpublished_archive_is_read_but_never_found(): void
    {
        $this->fakePdfText();
        $source = $this->archive();
        $source->update(['is_published' => false]);

        app(DocumentIndexer::class)->run($source);

        $this->get('/suche?q=chlorine')->assertOk()->assertDontSee('Wasser Handbuch');
    }

    public function test_documents_of_own_articles_are_found_only_while_the_article_is_released(): void
    {
        $this->fakePdfText();
        Storage::fake('attachments');
        Storage::disk('attachments')->put('pumpe.pdf', "Bedienung der Handpumpe\fDie Membran der Handpumpe wird alle zwei Jahre gewechselt, sonst verliert sie Druck.");

        $article = Article::factory()->create(['slug' => 'pumpe', 'title' => 'Wasserpumpe', 'attachments' => ['pumpe.pdf'], 'attachment_names' => ['pumpe.pdf' => 'Anleitung Pumpe.pdf']]);

        // Attaching a document asks for it to be read. The test queue runs the job at once.
        $this->assertSame(1, $article->source->fresh()->pdf_documents);

        $this->get('/suche?q=membran')->assertOk()
            ->assertSee('Wasserpumpe · Anleitung Pumpe.pdf · Seite 2')
            ->assertSee('/artikel/pumpe/dokument/1#page=2', false);

        $article->unpublish();
        $this->get('/suche?q=membran')->assertOk()->assertDontSee('Anleitung Pumpe');

        $article->publish();
        $article->update(['attachments' => [], 'attachment_names' => []]);
        $this->get('/suche?q=membran')->assertOk()->assertDontSee('Anleitung Pumpe');
    }

    public function test_an_index_of_an_earlier_layout_is_not_searched_and_is_replaced_by_reading_everything_again(): void
    {
        $this->fakePdfText();
        $source = $this->archive();
        app(DocumentIndexer::class)->run($source);
        $own = Source::factory()->create();
        $index = app(DocumentIndex::class);
        $db = $index->db();

        // The layout of the first version: no source inside the search table, no note about the layout.
        $db->statement('drop table page_text');
        $db->statement("create virtual table page_text using fts5(body, document_id unindexed, page unindexed, tokenize = 'unicode61 remove_diacritics 2')");
        $db->table('meta')->delete();
        $db->table('page_text')->insert(['body' => 'Boiling water for one minute makes it safe to drink.', 'document_id' => 1, 'page' => 1]);

        $this->assertFalse($index->isCurrent());
        $this->get('/suche?q=boiling')->assertOk()->assertDontSee('Seite 1');

        $this->artisan('ark:index-documents --now')->expectsOutputToContain('verworfen')->assertSuccessful();

        $this->assertTrue($index->isCurrent());
        $this->assertSame(DocumentIndexer::DONE, $source->refresh()->pdf_status);
        $this->assertSame(DocumentIndexer::DONE, $own->refresh()->pdf_status);
        $this->assertSame(1, $index->search($source->id, ['boiling'], 0, 10)['total']);
    }

    public function test_an_archive_is_read_again_when_the_index_has_lost_its_documents(): void
    {
        $this->fakePdfText();
        $source = $this->archive();
        app(DocumentIndexer::class)->run($source);

        $this->artisan('ark:index-documents --now')->expectsOutputToContain('0 Quelle(n)')->assertSuccessful();

        // The file was deleted by hand: the index is new and empty, the source still counts as read.
        app(DocumentIndex::class)->reset();
        $this->assertSame(0, app(DocumentIndex::class)->search($source->id, ['boiling'], 0, 10)['total']);

        $this->artisan('ark:index-documents --now')->expectsOutputToContain('1 Quelle(n)')->assertSuccessful();
        $this->assertSame(1, app(DocumentIndex::class)->search($source->id, ['boiling'], 0, 10)['total']);
    }

    public function test_a_broken_index_does_not_break_the_search(): void
    {
        Article::factory()->create(['title' => 'Kartoffeln lagern', 'body' => 'Kühl und dunkel.']);
        Source::query()->update(['pdf_text_pages' => 5]);
        config(['database.connections.documents.database' => '/nicht/vorhanden/documents.sqlite']);

        $this->get('/suche?q=kartoffeln')->assertOk()->assertSee('Kartoffeln lagern');
    }

    public function test_a_missing_program_is_reported_as_failure_and_keeps_the_archive_due(): void
    {
        $source = $this->archive();
        $this->app->bind(PdfText::class, fn () => new class extends PdfText
        {
            public function pages(string $file): array
            {
                throw new PdfTextMissing('missing');
            }
        });

        app(DocumentIndexer::class)->run($source);

        $this->assertSame(DocumentIndexer::FAILED, $source->fresh()->pdf_status);
        $this->assertNull($source->fresh()->pdf_indexed_book);
    }

    public function test_command_queues_new_and_updated_archives_only(): void
    {
        Queue::fake();
        $new = Source::factory()->archive('neu_en_all_2026-10')->create();
        $updated = Source::factory()->archive('alt_en_all_2026-11')->create(['pdf_indexed_book' => 'alt_en_all_2026-10', 'pdf_status' => DocumentIndexer::DONE]);
        Source::factory()->archive('fertig_en_all_2026-10')->create(['pdf_indexed_book' => 'fertig_en_all_2026-10', 'pdf_status' => DocumentIndexer::DONE]);
        Source::factory()->archive('laeuft_en_all_2026-10')->create(['pdf_status' => DocumentIndexer::RUNNING]);
        Source::factory()->create();

        $this->artisan('ark:index-documents')->assertSuccessful();

        Queue::assertPushed(IndexDocuments::class, 2);
        Queue::assertPushed(IndexDocuments::class, fn (IndexDocuments $job) => in_array($job->sourceId, [$new->id, $updated->id], true));
        $this->assertSame(DocumentIndexer::QUEUED, $new->fresh()->pdf_status);
    }

    public function test_administration_shows_the_state_and_starts_reading(): void
    {
        Queue::fake();
        $this->actingAs(User::factory()->admin()->create());
        $source = Source::factory()->archive(self::BOOK)->create(['pdf_status' => DocumentIndexer::DONE, 'pdf_documents' => 7, 'pdf_pages' => 314, 'pdf_text_pages' => 303]);

        Livewire::test(ListSources::class)
            ->assertSee('7 PDFs · 303 von 314 Seiten mit Text')
            ->callTableBulkAction('indexDocuments', [$source]);

        Queue::assertPushed(IndexDocuments::class, fn (IndexDocuments $job) => $job->sourceId === $source->id);
    }

    public function test_the_language_model_receives_the_page_as_a_passage(): void
    {
        $this->fakePdfText();
        $source = $this->archive();
        app(DocumentIndexer::class)->run($source);

        AiSettings::store(['enabled' => true, 'url' => 'http://model.test:8080/v1', 'model' => 'test-model']);
        Http::fake(['model.test:8080/v1/chat/completions' => fn (Request $request) => $request['stream']
            ? Http::response('data: '.json_encode(['choices' => [['delta' => ['content' => 'Zwei Tropfen je Liter [1].']]]])."\n\ndata: [DONE]\n\n")
            : Http::response(['choices' => [['message' => ['content' => "de: chlor wasser\nen: chlorine water"]]]])]);

        $stream = $this->get('/ki/antwort?q=Wie+desinfiziere+ich+Wasser+mit+Chlor%3F')->streamedContent();

        $this->assertStringContainsString('Wasser Handbuch · Seite 2', $stream);
        Http::assertSent(fn (Request $request) => ! ($request['stream'] ?? false)
            || str_contains($request['messages'][1]['content'], 'add two drops of bleach per litre'));
    }

    public function test_the_real_program_reads_a_pdf_page_by_page(): void
    {
        if (trim((string) shell_exec('command -v '.escapeshellarg(config('ark.pdftotext')))) === '') {
            $this->markTestSkipped('pdftotext is not installed here.');
        }

        $pages = (new PdfText)->pages(base_path('tests/Fixtures/documents/zwei-seiten.pdf'));

        $this->assertCount(2, $pages);
        $this->assertStringContainsString('Wasser abkochen', $pages[0]);
        $this->assertStringContainsString('Zweite Seite', $pages[1]);
    }
}
