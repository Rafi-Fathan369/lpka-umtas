<?php

use App\Http\Controllers\PublicWebsite\PublicAssetController;
use App\Http\Controllers\PublicWebsite\PublicWebsiteController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicWebsiteController::class, 'home'])->name('home');
Route::name('public.')->group(function (): void {
    Route::get('/sambutan-kepala-lpka', [PublicWebsiteController::class, 'greeting'])->name('greeting');
    Route::get('/profil/{slug}', [PublicWebsiteController::class, 'profile'])->name('profile');
    Route::get('/ormawa', [PublicWebsiteController::class, 'ormawas'])->name('ormawas');
    Route::get('/ormawa/{slug}', [PublicWebsiteController::class, 'ormawa'])->name('ormawa');
    Route::get('/bagian/{slug}', [PublicWebsiteController::class, 'division'])->name('division');
    Route::get('/layanan', [PublicWebsiteController::class, 'services'])->name('services');
    Route::get('/layanan/panduan', [PublicWebsiteController::class, 'guide'])->name('guide');
    Route::get('/layanan/faq', [PublicWebsiteController::class, 'faq'])->name('faq');
    Route::get('/layanan/{slug}', [PublicWebsiteController::class, 'service'])->name('service');
    Route::get('/berita', [PublicWebsiteController::class, 'news'])->name('news');
    Route::get('/berita/{slug}', [PublicWebsiteController::class, 'article'])->name('article');
    Route::get('/portal', [PublicWebsiteController::class, 'portal'])->name('portal');
    Route::get('/unduhan', [PublicWebsiteController::class, 'downloads'])->name('downloads');
    Route::get('/unduhan/{slug}/file', [PublicAssetController::class, 'download'])->name('download');
    Route::get('/media/{kind}/{identifier}', [PublicAssetController::class, 'image'])->whereIn('kind', ['profile', 'service', 'services', 'hero', 'post', 'organization', 'greeting', 'structure', 'ormawa', 'division'])->name('image');
    Route::get('/kontak', [PublicWebsiteController::class, 'contact'])->name('contact');
});
