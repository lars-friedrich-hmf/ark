<?php

use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

// Public reading routes. No account, no registration. The administration lives in Filament under /admin.
Route::get('/', HomeController::class)->name('home');
Route::get('/suche', SearchController::class)->name('search');
Route::get('/bibliothek', LibraryController::class)->name('library');
Route::get('/artikel/{slug}', [ArticleController::class, 'show'])->name('articles.show');

// Content of a Kiwix archive, fetched and cleaned by ARK. The path may contain slashes.
Route::get('/quelle/{source}/{path?}', [ArchiveController::class, 'show'])
    ->where('source', '[a-z0-9-]+')->where('path', '.*')->name('archive.show');
