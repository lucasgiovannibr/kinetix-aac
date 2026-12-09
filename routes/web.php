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
Route::get('/news/{slug}', [NewsController::class, 'show'])->name('news.show');
Route::get('/events', [\App\Http\Controllers\EventController::class, 'index'])->name('events');
Route::get('/characters', [\App\Http\Controllers\CharacterLookupController::class, 'show'])->name('characters');
Route::get('/serverinfo', [\App\Http\Controllers\InfoPageController::class, 'serverInfo'])->name('serverinfo');
Route::get('/vip', [\App\Http\Controllers\InfoPageController::class, 'vip'])->name('vip');
Route::get('/guide', [\App\Http\Controllers\InfoPageController::class, 'guide'])->name('guide');
Route::get('/download', [\App\Http\Controllers\InfoPageController::class, 'download'])->name('download');
Route::get('/deaths', [\App\Http\Controllers\DeathController::class, 'index'])->name('deaths');
Route::get('/guilds', [\App\Http\Controllers\GuildController::class, 'index'])->name('guilds');
Route::middleware('auth')->group(function () {
    Route::get('/guilds/create', [\App\Http\Controllers\GuildController::class, 'create'])->name('guilds.create');
    Route::post('/guilds', [\App\Http\Controllers\GuildController::class, 'store'])->middleware('throttle:6,1')->name('guilds.store');
    Route::get('/guilds/{name}/applications', [\App\Http\Controllers\GuildController::class, 'applications'])->name('guilds.applications');
    Route::post('/guilds/{name}/applications', [\App\Http\Controllers\GuildController::class, 'apply'])->middleware('throttle:10,1')->name('guilds.apply');
    Route::post('/guilds/{name}/applications/{application}', [\App\Http\Controllers\GuildController::class, 'decide'])->whereNumber('application')->name('guilds.applications.decide');
    Route::post('/guilds/{name}/applications/{application}/withdraw', [\App\Http\Controllers\GuildController::class, 'withdraw'])->whereNumber('application')->name('guilds.applications.withdraw');
});
Route::get('/guilds/{name}', [\App\Http\Controllers\GuildController::class, 'show'])->name('guilds.show');
Route::get('/guild-wars', [\App\Http\Controllers\GuildWarController::class, 'index'])->name('guild-wars');
Route::get('/guild-wars/{war}', [\App\Http\Controllers\GuildWarController::class, 'show'])->whereNumber('war')->name('guild-wars.show');
Route::get('/killstats', [\App\Http\Controllers\KillStatsController::class, 'index'])->name('killstats');
Route::get('/bazaar', [\App\Http\Controllers\BazaarController::class, 'index'])->name('bazaar');
Route::get('/bazaar/history', [\App\Http\Controllers\BazaarController::class, 'history'])->name('bazaar.history');
Route::middleware('auth')->group(function () {
    Route::get('/bazaar/my-auctions', [\App\Http\Controllers\BazaarController::class, 'mine'])->name('bazaar.mine');
    Route::get('/bazaar/bids', [\App\Http\Controllers\BazaarController::class, 'bids'])->name('bazaar.bids');
    Route::get('/bazaar/watched', [\App\Http\Controllers\BazaarController::class, 'watched'])->name('bazaar.watched');
    Route::post('/bazaar/{auction}/watch', [\App\Http\Controllers\BazaarController::class, 'toggleWatch'])->whereNumber('auction')->middleware('throttle:30,1')->name('bazaar.watch');
});
Route::get('/bans', [\App\Http\Controllers\BanController::class, 'index'])->name('bans');
Route::get('/polls', [\App\Http\Controllers\PollController::class, 'index'])->name('polls');
Route::get('/polls/{poll}', [\App\Http\Controllers\PollController::class, 'show'])->whereNumber('poll')->name('polls.show');
Route::post('/polls/{poll}', [\App\Http\Controllers\PollController::class, 'vote'])->whereNumber('poll')->middleware(['auth', 'throttle:10,1'])->name('polls.vote');
Route::get('/worlds', [\App\Http\Controllers\WorldController::class, 'index'])->name('worlds');
Route::get('/worlds/{name}', [\App\Http\Controllers\WorldController::class, 'show'])->name('worlds.show');
Route::get('/team', [\App\Http\Controllers\TeamController::class, 'index'])->name('team');
Route::get('/legal', [\App\Http\Controllers\LegalController::class, 'index'])->name('legal');
Route::get('/legal/{slug}', [\App\Http\Controllers\LegalController::class, 'show'])->name('legal.show');
Route::get('/highscores', [\App\Http\Controllers\HighscoreController::class, 'index'])->name('highscores');

// Dicas da tela de login do client (Services.hints no init.lua).
Route::get('/hints.json', \App\Http\Controllers\HintsController::class);

// Autenticação (visitantes)
// Login/vínculo social (OAuth). Funciona logado (vincular) ou não (entrar).
Route::get('/connections/{provider}', [\App\Http\Controllers\ConnectionController::class, 'redirect'])->middleware('throttle:20,1')->name('connections.redirect');
Route::get('/connections/{provider}/callback', [\App\Http\Controllers\ConnectionController::class, 'callback'])->middleware('throttle:20,1')->name('connections.callback');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:8,1');
    Route::get('/login/2fa', [\App\Http\Controllers\Auth\LoginController::class, 'twoFactor'])->name('login.2fa');
    Route::post('/login/2fa', [\App\Http\Controllers\Auth\LoginController::class, 'twoFactorVerify'])->middleware('throttle:10,1');

    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:6,1');

    Route::get('/recover', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/recover', [PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::post('/recover/key', [\App\Http\Controllers\Auth\RecoveryKeyResetController::class, 'store'])->middleware('throttle:5,1')->name('password.recovery-key');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'form'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:5,1')->name('password.update');
});

// Área da conta (logados)
Route::middleware('auth')->group(function () {
    Route::get('/account', [AccountController::class, 'show'])->name('account');
    Route::get('/account/manage', [AccountController::class, 'manage'])->name('account.manage');
    Route::post('/account/profile', [\App\Http\Controllers\AccountProfileController::class, 'update'])->name('account.profile');
    Route::post('/account/2fa/start', [\App\Http\Controllers\TwoFactorController::class, 'start'])->name('account.2fa.start');
    Route::post('/account/2fa/cancel', [\App\Http\Controllers\TwoFactorController::class, 'cancel'])->name('account.2fa.cancel');
    Route::post('/account/2fa/app/key', [\App\Http\Controllers\TwoFactorController::class, 'appKey'])->middleware('throttle:6,1')->name('account.2fa.app.key');
    Route::post('/account/2fa/app/confirm', [\App\Http\Controllers\TwoFactorController::class, 'appConfirm'])->middleware('throttle:10,1')->name('account.2fa.app.confirm');
    Route::post('/account/2fa/email/request', [\App\Http\Controllers\TwoFactorController::class, 'emailRequest'])->middleware('throttle:5,1')->name('account.2fa.email.request');
    Route::post('/account/2fa/email/confirm', [\App\Http\Controllers\TwoFactorController::class, 'emailConfirm'])->middleware('throttle:10,1')->name('account.2fa.email.confirm');
    Route::post('/account/2fa/disable/request', [\App\Http\Controllers\TwoFactorController::class, 'disableRequest'])->middleware('throttle:5,1')->name('account.2fa.disable.request');
    Route::post('/account/2fa/disable', [\App\Http\Controllers\TwoFactorController::class, 'disable'])->middleware('throttle:10,1')->name('account.2fa.disable');
    Route::get('/account/subscriptions', [\App\Http\Controllers\AccountServicesController::class, 'subscriptions'])->name('account.subscriptions');
    Route::get('/account/game-code', [\App\Http\Controllers\AccountServicesController::class, 'gameCode'])->name('account.game-code');
    Route::post('/account/game-code', [\App\Http\Controllers\AccountServicesController::class, 'redeem'])->middleware('throttle:10,1');
    Route::get('/account/recovery-key', [\App\Http\Controllers\AccountServicesController::class, 'recoveryKey'])->name('account.recovery-key');
    Route::post('/account/recovery-key/confirm', [\App\Http\Controllers\AccountServicesController::class, 'confirmRecoveryKey'])->name('account.recovery-key.confirm');
    Route::get('/account/badges', [\App\Http\Controllers\AccountExtrasController::class, 'badges'])->name('account.badges');
    Route::post('/account/badges', [\App\Http\Controllers\AccountExtrasController::class, 'saveBadges']);
    Route::get('/account/terminate', [\App\Http\Controllers\AccountExtrasController::class, 'terminate'])->name('account.terminate');
    Route::post('/account/terminate', [\App\Http\Controllers\AccountExtrasController::class, 'requestTermination'])->middleware('throttle:6,1');
    Route::post('/account/terminate/cancel', [\App\Http\Controllers\AccountExtrasController::class, 'cancelTermination'])->name('account.terminate.cancel');
    // Segurança da conta
    Route::get('/account/password', [\App\Http\Controllers\AccountSecurityController::class, 'password'])->name('account.password');
    Route::post('/account/password', [\App\Http\Controllers\AccountSecurityController::class, 'updatePassword'])->middleware('throttle:6,1');
    Route::get('/account/email', [\App\Http\Controllers\AccountSecurityController::class, 'email'])->name('account.email');
    Route::post('/account/email', [\App\Http\Controllers\AccountSecurityController::class, 'updateEmail'])->middleware('throttle:6,1');
    Route::get('/account/sessions', [\App\Http\Controllers\AccountSecurityController::class, 'sessions'])->name('account.sessions');
    Route::delete('/account/sessions/others', [\App\Http\Controllers\AccountSecurityController::class, 'destroyOtherSessions'])->name('account.sessions.others');
    Route::delete('/account/sessions/{id}', [\App\Http\Controllers\AccountSecurityController::class, 'destroySession'])->name('account.sessions.destroy');
    Route::get('/account/temp-password', [\App\Http\Controllers\AccountSecurityController::class, 'tempPassword'])->name('account.temp-password');
    Route::post('/account/temp-password', [\App\Http\Controllers\AccountSecurityController::class, 'issueTempPassword'])->middleware('throttle:6,1');
    Route::delete('/account/temp-password', [\App\Http\Controllers\AccountSecurityController::class, 'revokeTempPassword']);
    Route::get('/account/twitch', [\App\Http\Controllers\TwitchController::class, 'index'])->name('account.twitch');
    Route::post('/account/twitch/apply', [\App\Http\Controllers\TwitchController::class, 'apply'])->middleware('throttle:5,1')->name('account.twitch.apply');
    Route::get('/account/connections', [\App\Http\Controllers\ConnectionController::class, 'index'])->name('account.connections');
    Route::delete('/account/connections/{provider}', [\App\Http\Controllers\ConnectionController::class, 'destroy'])->name('account.connections.destroy');
    // Oculto e principal: aparecem na lista "Select Character" do client.
    Route::post('/account/characters/{player}/hidden', [AccountController::class, 'toggleHidden'])->whereNumber('player');
    Route::post('/account/characters/{player}/main', [AccountController::class, 'toggleMain'])->whereNumber('player');
    // Personagens
    Route::get('/account/characters/create', [\App\Http\Controllers\CharacterController::class, 'create'])->name('account.characters.create');
    Route::post('/account/characters', [\App\Http\Controllers\CharacterController::class, 'store'])->middleware('throttle:10,1')->name('account.characters.store');
    Route::get('/account/characters/{player}/edit', [\App\Http\Controllers\CharacterController::class, 'edit'])->whereNumber('player')->name('account.characters.edit');
    Route::put('/account/characters/{player}', [\App\Http\Controllers\CharacterController::class, 'update'])->whereNumber('player')->name('account.characters.update');
    Route::get('/account/characters/{player}/delete', [\App\Http\Controllers\CharacterController::class, 'delete'])->whereNumber('player')->name('account.characters.delete');
    Route::post('/account/characters/{player}/delete/cancel', [\App\Http\Controllers\CharacterController::class, 'cancelDeletion'])->whereNumber('player')->name('account.characters.delete.cancel');
    Route::delete('/account/characters/{player}', [\App\Http\Controllers\CharacterController::class, 'destroy'])->whereNumber('player')->middleware('throttle:6,1')->name('account.characters.destroy');

    // Tickets de suporte
    Route::get('/support', [\App\Http\Controllers\TicketController::class, 'index'])->name('support');
    Route::get('/account/tickets', fn () => redirect()->route('support'))->name('account.tickets');
    Route::get('/account/tickets/create', [\App\Http\Controllers\TicketController::class, 'create'])->name('account.tickets.create');
    Route::post('/account/tickets', [\App\Http\Controllers\TicketController::class, 'store'])->middleware('throttle:5,1')->name('account.tickets.store');
    Route::get('/account/tickets/{ticket}', [\App\Http\Controllers\TicketController::class, 'show'])->whereNumber('ticket')->name('account.tickets.show');
    Route::post('/account/tickets/{ticket}/reply', [\App\Http\Controllers\TicketController::class, 'reply'])->whereNumber('ticket')->middleware('throttle:10,1')->name('account.tickets.reply');
    Route::get('/account/tickets/{ticket}/attachments/{attachment}', [\App\Http\Controllers\TicketController::class, 'attachment'])->whereNumber(['ticket', 'attachment'])->name('account.tickets.attachment');
    Route::post('/account/tickets/{ticket}/close', [\App\Http\Controllers\TicketController::class, 'close'])->whereNumber('ticket')->name('account.tickets.close');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
});

// Páginas do menu ainda não implementadas: mostram "em breve" até virarem controllers reais.
$implemented = ['/bans', '/polls', '/bazaar', '/bazaar/history', '/team', '/legal', '/support', '/killstats', '/deaths', '/guilds', '/guild-wars', '/news', '/events', '/highscores', '/characters', '/serverinfo', '/vip', '/guide', '/download', '/recover', '/register'];
foreach (config('ot.menu') as $items) {
    foreach ($items as $item) {
        if (in_array($item['href'], $implemented, true) || ($item['external'] ?? false) || ($item['auth'] ?? false)) {
            continue;
        }
        Route::get($item['href'], fn () => view('pages.soon', ['title' => $item['label']]));
    }
}

Route::middleware('auth')->group(function () {
    Route::get('/shop', [\App\Http\Controllers\ShopController::class, 'index'])->name('shop');
    Route::get('/shop/subscriptions', [\App\Http\Controllers\ShopController::class, 'subscriptions'])->name('shop.subscriptions');
    Route::post('/shop/subscriptions/cancel', [\App\Http\Controllers\ShopController::class, 'cancelSubscription'])->name('shop.subscriptions.cancel');
    Route::get('/shop/orders/{order}', [\App\Http\Controllers\ShopController::class, 'done'])->whereNumber('order')->name('shop.done');
    Route::get('/shop/{product}', [\App\Http\Controllers\ShopController::class, 'review'])->name('shop.review');
    Route::post('/shop/{product}', [\App\Http\Controllers\ShopController::class, 'checkout'])->middleware('throttle:10,1')->name('shop.checkout');
});
Route::post('/stripe/webhook', [\App\Http\Controllers\ShopController::class, 'webhook'])->name('stripe.webhook');

// Catálogo de componentes de interface: só em desenvolvimento (APP_ENV=local).
if (app()->environment('local')) {
    Route::view('/dev/ui', 'dev.ui')->name('dev.ui');
}
