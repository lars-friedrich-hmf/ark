<?php

use App\Http\Controllers\AiController;
use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\ArchiveOriginalController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\SearchController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

// Public reading routes. No account, no registration. The administration lives in Filament under /admin.
Route::get('/', HomeController::class)->name('home');
Route::get('/suche', SearchController::class)->name('search');
Route::get('/bibliothek', LibraryController::class)->name('library');
Route::get('/artikel/{slug}', [ArticleController::class, 'show'])->name('articles.show');
Route::get('/artikel/{slug}/dokument/{number}', [ArticleController::class, 'document'])->whereNumber('number')->name('articles.document');

// Optional answers from a language model in the local network. Hidden while it is switched off.
Route::get('/ki', [AiController::class, 'show'])->name('ai.show');
Route::get('/ki/status', [AiController::class, 'status'])->name('ai.status');
Route::get('/ki/antwort', [AiController::class, 'answer'])->middleware('throttle:10,1')->name('ai.answer');

// Unchanged entries of an archive for the sandboxed frame of the original view.
Route::get('/original/{source}/{path?}', ArchiveOriginalController::class)
    ->where('source', '[a-z0-9-]+')->where('path', '.*')->name('archive.original')
    // No session and no cookies: these answers are foreign content.
    ->withoutMiddleware([StartSession::class, ShareErrorsFromSession::class, PreventRequestForgery::class, EncryptCookies::class, AddQueuedCookiesToResponse::class]);

// Content of a Kiwix archive, fetched and cleaned by ARK. The path may contain slashes.
Route::get('/quelle/{source}/{path?}', [ArchiveController::class, 'show'])
    ->where('source', '[a-z0-9-]+')->where('path', '.*')->name('archive.show');
