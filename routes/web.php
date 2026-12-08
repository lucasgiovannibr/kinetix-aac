<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\NewsController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/news');

// Mesmo web service de /api/login, para clients configurados com o caminho clássico login.php.
Route::post('/login.php', [\App\Http\Controllers\Api\ClientLoginController::class, 'handle'])->middleware('throttle:60,1');
Route::get('/news', [NewsController::class, 'index'])->name('news');

// Dicas da tela de login do client (Services.hints no init.lua).
Route::get('/hints.json', \App\Http\Controllers\HintsController::class);

// Autenticação (visitantes)
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:8,1');

    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:6,1');

    Route::get('/recover', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/recover', [PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'form'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:5,1')->name('password.update');
});

// Área da conta (logados)
Route::middleware('auth')->group(function () {
    Route::get('/account', [AccountController::class, 'show'])->name('account');
    Route::post('/account/password', [AccountController::class, 'updatePassword'])->middleware('throttle:6,1');
    // Oculto e principal: aparecem na lista "Select Character" do client.
    Route::post('/account/characters/{player}/hidden', [AccountController::class, 'toggleHidden'])->whereNumber('player');
    Route::post('/account/characters/{player}/main', [AccountController::class, 'toggleMain'])->whereNumber('player');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
});

// Páginas do menu ainda não implementadas: mostram "em breve" até virarem controllers reais.
$implemented = ['/news', '/recover'];
foreach (config('ot.menu') as $items) {
    foreach ($items as $item) {
        if (in_array($item['href'], $implemented, true)) {
            continue;
        }
        Route::get($item['href'], fn () => view('pages.soon', ['title' => $item['label']]));
    }
}

foreach (['/download' => 'Download', '/shop' => 'Obter Coins'] as $path => $title) {
    Route::get($path, fn () => view('pages.soon', ['title' => $title]));
}
