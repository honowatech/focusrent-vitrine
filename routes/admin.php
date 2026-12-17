<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\MailSettingController;
use App\Http\Controllers\Admin\MessageController;
use App\Http\Controllers\Admin\PasswordResetController;
use App\Http\Controllers\Admin\PwaController;
use App\Http\Controllers\Admin\SearchQueryController;
use App\Http\Controllers\Admin\SiteModeController;
use App\Http\Controllers\Admin\VisitController;
use App\Http\Middleware\VerifyCsrfToken;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

// Sans session : le navigateur charge ces fichiers en arrière-plan, et la session les retiendrait
// comme « page précédente », ce qui renverrait les formulaires en erreur vers /admin/sw.js.
Route::withoutMiddleware([StartSession::class, ShareErrorsFromSession::class, VerifyCsrfToken::class])->group(function () {
    Route::get('/admin/manifest.webmanifest', [PwaController::class, 'manifest'])->name('admin.manifest');
    Route::get('/admin/sw.js', [PwaController::class, 'serviceWorker'])->name('admin.sw');
});

Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [AuthController::class, 'show'])->name('login');
    Route::post('/admin/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::post('/admin/setup', [AuthController::class, 'setup'])->middleware('throttle:5,1');
    Route::get('/admin/mot-de-passe-oublie', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/admin/mot-de-passe-oublie', [PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/admin/reinitialiser/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/admin/reinitialiser', [PasswordResetController::class, 'update'])->middleware('throttle:5,1')->name('password.update');
});

Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [VisitController::class, 'index'])->name('visits');
    Route::get('/recherches', [SearchQueryController::class, 'index'])->name('searches');
    Route::get('/messages', [MessageController::class, 'index'])->name('messages');
    Route::get('/messages/{message}', [MessageController::class, 'show'])->name('messages.show');
    Route::get('/mail', [MailSettingController::class, 'edit'])->name('mail');
    Route::post('/mail', [MailSettingController::class, 'update'])->name('mail.update');
    Route::get('/mode', [SiteModeController::class, 'edit'])->name('mode');
    Route::post('/mode', [SiteModeController::class, 'update'])->name('mode.update');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
