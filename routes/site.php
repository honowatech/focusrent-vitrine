<?php

use App\Http\Controllers\BlogController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\SeoController;
use App\Support\Locales;
use Illuminate\Support\Facades\Route;

$locale = Locales::groupLocale();

Route::middleware('site.mode')->group(function () use ($locale) {
    Route::get('/', [PageController::class, 'home'])->name('index');
    Route::get(Locales::pagePath('pricing', $locale), [PageController::class, 'pricing'])->name('pricing');
    Route::get('/about', [PageController::class, 'about'])->name('about');
    Route::get('/faq', [PageController::class, 'faq'])->name('faq');
    Route::get('/contact', [PageController::class, 'contact'])->name('contact');
    Route::post('/contact', [ContactController::class, 'sendMail'])->name('contact.send');
    Route::get('/privacy', [PageController::class, 'privacy'])->name('privacy');
    Route::get('/terms', [PageController::class, 'terms'])->name('terms');
    Route::get('/exemple-releve-annuel', [PageController::class, 'releve'])->name('releve');
    Route::get('/blog', [BlogController::class, 'index'])->name('blog');
    Route::get('/blog/categorie/{category}', [BlogController::class, 'category'])
        ->where('category', '[a-z0-9-]+')
        ->name('blog.category');
    Route::get('/blog/{slug}', [BlogController::class, 'show'])
        ->where('slug', '[a-z0-9-]+')
        ->name('blog.show');
    Route::get('/llms.txt', [SeoController::class, 'llms'])->name('llms');
    Route::get('/llms-full.txt', [SeoController::class, 'llmsFull'])->name('llms-full');
});
