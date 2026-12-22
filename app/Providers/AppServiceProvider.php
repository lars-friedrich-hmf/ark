<?php

namespace App\Providers;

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

        //
    }

    public function boot(): void
    {
        // Footer of the public layout: number of released sources and their latest change.
        View::composer('components.layouts.app', function (ViewInstance $view): void {
            $visible = Article::query()->visibleToReaders();

            $view->with([
                'footerSourceCount' => Source::query()->visibleToReaders()->count(),
                'footerUpdatedAt' => ($latest = $visible->max('articles.updated_at')) ? now()->parse($latest) : null,
            ]);
        });
    }
}
