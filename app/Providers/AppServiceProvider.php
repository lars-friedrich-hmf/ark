<?php

namespace App\Providers;

use App\Ai\AiClient;
use App\Documents\DocumentIndex;
use App\Models\Article;
use App\Models\Source;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Device manuals are larger than Livewire's default limit of 12 MB for uploads.
        config(['livewire.temporary_file_upload.rules' => ['required', 'file', 'max:'.(64 * 1024)]]);

        // One per process: it remembers whether the tables of the index exist.
        $this->app->singleton(DocumentIndex::class);
    }

    public function boot(): void
    {
        // The button "KI befragen" exists only while the model is switched on in the administration.
        View::composer('components.search-form', function (ViewInstance $view): void {
            $client = app(AiClient::class);
            $enabled = $client->settings()->isConfigured();

            $view->with(['aiEnabled' => $enabled, 'aiAvailable' => $enabled && $client->wasAvailable()]);
        });

        // Number of released sources and their latest change, for the footer and the page headers.
        View::composer(['components.layouts.app', 'library.index'], function (ViewInstance $view): void {
            $visible = Article::query()->visibleToReaders();

            $view->with([
                'footerSourceCount' => Source::query()->visibleToReaders()->count(),
                'footerUpdatedAt' => ($latest = $visible->max('articles.updated_at')) ? now()->parse($latest) : null,
            ]);
        });
    }
}
