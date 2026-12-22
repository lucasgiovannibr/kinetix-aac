<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AccountExtrasController;
use App\Http\Controllers\AccountProfileController;
use App\Http\Controllers\AccountRequirementController;
use App\Http\Controllers\AccountSecurityController;
use App\Http\Controllers\AccountServicesController;
use App\Http\Controllers\Admin\AccountFreezeController as AdminAccountFreezeController;
use App\Http\Controllers\Admin\AccountNoteController as AdminAccountNoteController;
use App\Http\Controllers\Admin\AccountRequirementController as AdminAccountRequirementController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BazaarController as AdminBazaarController;
use App\Http\Controllers\Admin\BusinessReportController as AdminBusinessReportController;
use App\Http\Controllers\Admin\ChangelogController as AdminChangelogController;
use App\Http\Controllers\Admin\CoinApprovalController as AdminCoinApprovalController;
use App\Http\Controllers\Admin\CoinController as AdminCoinController;
use App\Http\Controllers\Admin\CrashReportController as AdminCrashReportController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DiscordAlertController as AdminDiscordAlertController;
use App\Http\Controllers\Admin\EconomyController as AdminEconomyController;
use App\Http\Controllers\Admin\ForbiddenNameController as AdminForbiddenNameController;
use App\Http\Controllers\Admin\FraudAlertController as AdminFraudAlertController;
use App\Http\Controllers\Admin\GameCodeController as AdminGameCodeController;
use App\Http\Controllers\Admin\GuildModerationController as AdminGuildModerationController;
use App\Http\Controllers\Admin\HouseController as AdminHouseController;
use App\Http\Controllers\Admin\ItemBackupController as AdminItemBackupController;
use App\Http\Controllers\Admin\ItemSearchController as AdminItemSearchController;
use App\Http\Controllers\Admin\KnownIssueController as AdminKnownIssueController;
use App\Http\Controllers\Admin\NewsController as AdminNewsController;
use App\Http\Controllers\Admin\PartnerController as AdminPartnerController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\PlayerController as AdminPlayerController;
use App\Http\Controllers\Admin\PollController as AdminPollController;
use App\Http\Controllers\Admin\PunishmentController as AdminPunishmentController;
use App\Http\Controllers\Admin\ReportQueueController as AdminReportQueueController;
use App\Http\Controllers\Admin\ScheduledEventController;
use App\Http\Controllers\Admin\SearchController as AdminSearchController;
use App\Http\Controllers\Admin\SiteNoticeController as AdminSiteNoticeController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Admin\SupportActionController as AdminSupportActionController;
use App\Http\Controllers\Admin\SupportPerformanceController as AdminSupportPerformanceController;
use App\Http\Controllers\Admin\TicketController as AdminTicketController;
use App\Http\Controllers\Admin\TicketReplyController;
use App\Http\Controllers\Admin\TutorController as AdminTutorController;
use App\Http\Controllers\Admin\WorldHealthController as AdminWorldHealthController;
use App\Http\Controllers\Api\ClientLoginController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RecoveryKeyResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BanController;
use App\Http\Controllers\BazaarController;
use App\Http\Controllers\ChangelogController;
use App\Http\Controllers\CharacterController;
use App\Http\Controllers\CharacterLookupController;
use App\Http\Controllers\ConnectionController;
use App\Http\Controllers\DeathController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\GuildController;
use App\Http\Controllers\GuildEventController;
use App\Http\Controllers\GuildInviteController;
use App\Http\Controllers\GuildLeadershipController;
use App\Http\Controllers\GuildMemberController;
use App\Http\Controllers\GuildProfileController;
use App\Http\Controllers\GuildRankController;
use App\Http\Controllers\GuildWarActionController;
use App\Http\Controllers\GuildWarController;
use App\Http\Controllers\HighscoreController;
use App\Http\Controllers\HintsController;
use App\Http\Controllers\InfoPageController;
use App\Http\Controllers\KillStatsController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\PollController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\SupportRecoveryController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\TutorController;
use App\Http\Controllers\TwitchController;
use App\Http\Controllers\TwoFactorController;
use App\Http\Controllers\WorldController;
use App\Http\Middleware\EnsureStaffTwoFactor;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

// Limite de acessos: `throttle:máximo,minutos,contador`. Sempre dê nome ao contador; sem ele, todas as rotas
// somam no mesmo (por IP ou conta) e uma bloqueia a outra. Rotas que protegem a mesma coisa dividem o nome
// de propósito: `account-password` (todas as que conferem a senha da conta logada), `2fa-confirm`, `2fa-email`.
Route::redirect('/', '/news')->name('home');

// Mesmo web service de /api/login, para clients configurados com o caminho clássico login.php.
Route::post('/login.php', [ClientLoginController::class, 'handle'])->middleware('throttle:60,1,client-login')->name('client.login');
Route::get('/news', [NewsController::class, 'index'])->name('news');
Route::get('/news/{slug}', [NewsController::class, 'show'])->name('news.show');
Route::get('/changelog', [ChangelogController::class, 'index'])->name('changelog');
Route::get('/events', [EventController::class, 'index'])->name('events');
Route::get('/characters', [CharacterLookupController::class, 'show'])->name('characters');
Route::get('/serverinfo', [InfoPageController::class, 'serverInfo'])->name('serverinfo');
Route::get('/vip', [InfoPageController::class, 'vip'])->name('vip');
Route::get('/guide', [InfoPageController::class, 'guide'])->name('guide');
Route::get('/download', [InfoPageController::class, 'download'])->name('download');
Route::get('/deaths', [DeathController::class, 'index'])->name('deaths');
Route::get('/guilds', [GuildController::class, 'index'])->name('guilds');
Route::middleware('auth')->group(function () {
    Route::get('/guilds/create', [GuildController::class, 'create'])->name('guilds.create');
    Route::post('/guilds', [GuildController::class, 'store'])->middleware('throttle:6,1,account-password')->name('guilds.store');
    Route::get('/guilds/{name}/applications', [GuildController::class, 'applications'])->name('guilds.applications');
    Route::post('/guilds/{name}/applications', [GuildController::class, 'apply'])->middleware('throttle:10,1,guild-apply')->name('guilds.apply');
    Route::post('/guilds/{name}/applications/{application}', [GuildController::class, 'decide'])->whereNumber('application')->name('guilds.applications.decide');
    Route::post('/guilds/{name}/applications/toggle', [GuildController::class, 'toggleApplications'])->name('guilds.applications.toggle');
    Route::post('/guilds/{name}/applications/{application}/withdraw', [GuildController::class, 'withdraw'])->whereNumber('application')->name('guilds.applications.withdraw');
    Route::post('/guilds/{name}/invites', [GuildInviteController::class, 'store'])->middleware('throttle:20,1,guild-invite')->name('guilds.invites.store');
    Route::delete('/guilds/{name}/invites/{player}', [GuildInviteController::class, 'destroy'])->whereNumber('player')->name('guilds.invites.destroy');
    Route::post('/guilds/{name}/invites/{player}/accept', [GuildInviteController::class, 'accept'])->whereNumber('player')->name('guilds.invites.accept');
    Route::post('/guilds/{name}/invites/{player}/decline', [GuildInviteController::class, 'decline'])->whereNumber('player')->name('guilds.invites.decline');
    Route::post('/guilds/{name}/leave', [GuildMemberController::class, 'leave'])->name('guilds.leave');
    Route::get('/guilds/{name}/manage', [GuildController::class, 'manage'])->name('guilds.manage');
    Route::put('/guilds/{name}/members/{player}', [GuildMemberController::class, 'update'])->whereNumber('player')->name('guilds.members.update');
    Route::delete('/guilds/{name}/members/{player}', [GuildMemberController::class, 'destroy'])->whereNumber('player')->name('guilds.members.destroy');
    Route::put('/guilds/{name}/ranks', [GuildRankController::class, 'update'])->name('guilds.ranks.update');
    Route::post('/guilds/{name}/ranks', [GuildRankController::class, 'store'])->name('guilds.ranks.store');
    Route::delete('/guilds/{name}/ranks/{rank}', [GuildRankController::class, 'destroy'])->whereNumber('rank')->name('guilds.ranks.destroy');
    Route::put('/guilds/{name}/profile', [GuildProfileController::class, 'update'])->name('guilds.profile.update');
    Route::post('/guilds/{name}/logo', [GuildProfileController::class, 'storeLogo'])->middleware('throttle:10,1,guild-logo')->name('guilds.logo.store');
    Route::delete('/guilds/{name}/logo', [GuildProfileController::class, 'destroyLogo'])->name('guilds.logo.destroy');
});
Route::get('/guilds/{name}', [GuildController::class, 'show'])->name('guilds.show');
Route::get('/guilds/{name}/logo', [GuildProfileController::class, 'showLogo'])->name('guilds.logo');
Route::middleware('auth')->group(function () {
    Route::post('/guilds/{name}/leader', [GuildLeadershipController::class, 'transfer'])->middleware('throttle:6,1,account-password')->name('guilds.leader.transfer');
    Route::get('/guilds/{name}/events', [GuildEventController::class, 'index'])->name('guilds.events');
    Route::delete('/guilds/{name}', [GuildLeadershipController::class, 'dissolve'])->middleware('throttle:6,1,account-password')->name('guilds.destroy');
});
Route::get('/guilds/{name}/wars', [GuildWarActionController::class, 'index'])->name('guilds.wars');
Route::middleware('auth')->group(function () {
    Route::post('/guilds/{name}/wars', [GuildWarActionController::class, 'store'])->middleware('throttle:10,1,guild-war')->name('guilds.wars.store');
    Route::post('/guilds/{name}/wars/{war}/accept', [GuildWarActionController::class, 'accept'])->whereNumber('war')->name('guilds.wars.accept');
    Route::post('/guilds/{name}/wars/{war}/decline', [GuildWarActionController::class, 'decline'])->whereNumber('war')->name('guilds.wars.decline');
    Route::post('/guilds/{name}/wars/{war}/cancel', [GuildWarActionController::class, 'cancel'])->whereNumber('war')->name('guilds.wars.cancel');
    Route::post('/guilds/{name}/wars/{war}/surrender', [GuildWarActionController::class, 'surrender'])->whereNumber('war')->middleware('throttle:6,1,account-password')->name('guilds.wars.surrender');
});
Route::get('/guild-wars', [GuildWarController::class, 'index'])->name('guild-wars');
Route::get('/guild-wars/{war}', [GuildWarController::class, 'show'])->whereNumber('war')->name('guild-wars.show');
Route::get('/killstats', [KillStatsController::class, 'index'])->name('killstats');
Route::get('/bazaar', [BazaarController::class, 'index'])->name('bazaar');
Route::get('/bazaar/history', [BazaarController::class, 'history'])->name('bazaar.history');
Route::get('/bazaar/{auction}', [BazaarController::class, 'show'])->whereNumber('auction')->name('bazaar.show');
Route::middleware('auth')->group(function () {
    Route::get('/bazaar/my-auctions', [BazaarController::class, 'mine'])->name('bazaar.mine');
    Route::get('/bazaar/bids', [BazaarController::class, 'bids'])->name('bazaar.bids');
    Route::get('/bazaar/watched', [BazaarController::class, 'watched'])->name('bazaar.watched');
    Route::post('/bazaar/{auction}/watch', [BazaarController::class, 'toggleWatch'])->whereNumber('auction')->middleware('throttle:30,1,bazaar-watch')->name('bazaar.watch');
    Route::post('/bazaar/{auction}/cancel', [BazaarController::class, 'cancel'])->whereNumber('auction')->middleware(['throttle:10,1,bazaar-cancel', 'not-frozen'])->name('bazaar.cancel');
    Route::get('/bazaar/{auction}/bid', [BazaarController::class, 'confirmBid'])->whereNumber('auction')->name('bazaar.bid');
    Route::post('/bazaar/{auction}/bid', [BazaarController::class, 'placeBid'])->whereNumber('auction')->middleware(['throttle:20,1,bazaar-bid', 'not-frozen'])->name('bazaar.bid.store');
});
Route::get('/bans', [BanController::class, 'index'])->name('bans');
Route::get('/polls', [PollController::class, 'index'])->name('polls');
Route::get('/polls/{poll}', [PollController::class, 'show'])->whereNumber('poll')->name('polls.show');
Route::get('/polls/options/{option}/image', [PollController::class, 'optionImage'])->whereNumber('option')->name('polls.option-image');
Route::post('/polls/{poll}', [PollController::class, 'vote'])->whereNumber('poll')->middleware(['auth', 'throttle:10,1,poll-vote'])->name('polls.vote');
Route::get('/worlds', [WorldController::class, 'index'])->name('worlds');
Route::get('/worlds/{name}', [WorldController::class, 'show'])->name('worlds.show');
Route::get('/team', [TeamController::class, 'index'])->name('team');
Route::get('/legal', [LegalController::class, 'index'])->name('legal');
Route::get('/legal/{slug}', [LegalController::class, 'show'])->name('legal.show');
Route::get('/highscores', [HighscoreController::class, 'index'])->name('highscores');

// Dicas da tela de login do client (Services.hints no init.lua).
Route::get('/hints.json', HintsController::class)->name('hints');

// Autenticação (visitantes)
// Login/vínculo social (OAuth). Funciona logado (vincular) ou não (entrar).
Route::get('/connections/{provider}', [ConnectionController::class, 'redirect'])->middleware('throttle:20,1,connections')->name('connections.redirect');
Route::get('/connections/{provider}/callback', [ConnectionController::class, 'callback'])->middleware('throttle:20,1,connections')->name('connections.callback');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:8,1,login')->name('login.store');
    Route::get('/login/2fa', [LoginController::class, 'twoFactor'])->name('login.2fa');
    Route::post('/login/2fa', [LoginController::class, 'twoFactorVerify'])->middleware('throttle:10,1,login-2fa')->name('login.2fa.verify');

    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:6,1,register')->name('register.store');

    Route::get('/recover', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/recover', [PasswordResetController::class, 'email'])->middleware('throttle:5,1,recover-email')->name('password.email');
    Route::post('/recover/key', [RecoveryKeyResetController::class, 'store'])->middleware('throttle:5,1,recover-key')->name('password.recovery-key');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'form'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:5,1,reset-password')->name('password.update');
});

// Recuperação de conta sem login: o visitante acompanha o pedido pelo link secreto (token).
Route::controller(SupportRecoveryController::class)->group(function () {
    Route::get('/support/recover', 'create')->name('support.recovery');
    Route::post('/support/recover', 'store')->middleware('throttle:3,60,support-recovery')->name('support.recovery.store');
    Route::get('/support/ticket/{ticket}/{token}', 'show')->whereNumber('ticket')->middleware('throttle:30,1,support-guest-view')->name('support.guest.show');
    Route::post('/support/ticket/{ticket}/{token}/reply', 'reply')->whereNumber('ticket')->middleware('throttle:10,1,support-guest-write')->name('support.guest.reply');
    Route::post('/support/ticket/{ticket}/{token}/rate', 'rate')->whereNumber('ticket')->middleware('throttle:10,1,support-guest-write')->name('support.guest.rate');
    Route::get('/support/ticket/{ticket}/{token}/attachments/{attachment}', 'attachment')->whereNumber(['ticket', 'attachment'])->middleware('throttle:30,1,support-guest-view')->name('support.guest.attachment');
});

// Área da conta (logados)
Route::middleware('auth')->group(function () {
    Route::get('/account', [AccountController::class, 'show'])->name('account');
    Route::get('/account/manage', [AccountController::class, 'manage'])->name('account.manage');
    Route::post('/account/profile', [AccountProfileController::class, 'update'])->name('account.profile');
    Route::post('/account/2fa/start', [TwoFactorController::class, 'start'])->name('account.2fa.start');
    Route::post('/account/2fa/cancel', [TwoFactorController::class, 'cancel'])->name('account.2fa.cancel');
    Route::post('/account/2fa/app/key', [TwoFactorController::class, 'appKey'])->middleware('throttle:6,1,2fa-recovery-key')->name('account.2fa.app.key');
    Route::post('/account/2fa/app/confirm', [TwoFactorController::class, 'appConfirm'])->middleware('throttle:10,1,2fa-confirm')->name('account.2fa.app.confirm');
    Route::post('/account/2fa/email/request', [TwoFactorController::class, 'emailRequest'])->middleware('throttle:5,1,2fa-email')->name('account.2fa.email.request');
    Route::post('/account/2fa/email/confirm', [TwoFactorController::class, 'emailConfirm'])->middleware('throttle:10,1,2fa-confirm')->name('account.2fa.email.confirm');
    Route::post('/account/2fa/disable/request', [TwoFactorController::class, 'disableRequest'])->middleware('throttle:5,1,2fa-email')->name('account.2fa.disable.request');
    Route::post('/account/2fa/disable', [TwoFactorController::class, 'disable'])->middleware('throttle:10,1,account-password')->name('account.2fa.disable');
    Route::get('/account/subscriptions', [AccountServicesController::class, 'subscriptions'])->name('account.subscriptions');
    Route::get('/account/game-code', [AccountServicesController::class, 'gameCode'])->name('account.game-code');
    Route::post('/account/game-code', [AccountServicesController::class, 'redeem'])->middleware(['throttle:10,1,game-code', 'not-frozen'])->name('account.game-code.redeem');
    Route::get('/account/recovery-key', [AccountServicesController::class, 'recoveryKey'])->name('account.recovery-key');
    Route::post('/account/recovery-key/confirm', [AccountServicesController::class, 'confirmRecoveryKey'])->name('account.recovery-key.confirm');
    Route::get('/account/badges', [AccountExtrasController::class, 'badges'])->name('account.badges');
    Route::post('/account/badges', [AccountExtrasController::class, 'saveBadges'])->name('account.badges.update');
    Route::get('/account/terminate', [AccountExtrasController::class, 'terminate'])->name('account.terminate');
    Route::post('/account/terminate', [AccountExtrasController::class, 'requestTermination'])->middleware(['throttle:6,1,account-password', 'not-frozen'])->name('account.terminate.request');
    Route::post('/account/terminate/cancel', [AccountExtrasController::class, 'cancelTermination'])->name('account.terminate.cancel');
    // Segurança da conta
    Route::get('/account/password', [AccountSecurityController::class, 'password'])->name('account.password');
    Route::post('/account/password', [AccountSecurityController::class, 'updatePassword'])->middleware('throttle:6,1,account-password')->name('account.password.update');
    Route::get('/account/email', [AccountSecurityController::class, 'email'])->name('account.email');
    Route::post('/account/email', [AccountSecurityController::class, 'updateEmail'])->middleware(['throttle:6,1,account-password', 'not-frozen'])->name('account.email.update');
    Route::get('/account/sessions', [AccountSecurityController::class, 'sessions'])->name('account.sessions');
    Route::delete('/account/sessions/others', [AccountSecurityController::class, 'destroyOtherSessions'])->name('account.sessions.others');
    Route::delete('/account/sessions/{id}', [AccountSecurityController::class, 'destroySession'])->name('account.sessions.destroy');
    Route::get('/account/temp-password', [AccountSecurityController::class, 'tempPassword'])->name('account.temp-password');
    Route::post('/account/temp-password', [AccountSecurityController::class, 'issueTempPassword'])->middleware('throttle:6,1,temp-password')->name('account.temp-password.issue');
    Route::delete('/account/temp-password', [AccountSecurityController::class, 'revokeTempPassword'])->name('account.temp-password.revoke');
    Route::get('/account/twitch', [TwitchController::class, 'index'])->name('account.twitch');
    Route::post('/account/twitch/apply', [TwitchController::class, 'apply'])->middleware('throttle:5,1,twitch-apply')->name('account.twitch.apply');
    Route::get('/account/tutor', [TutorController::class, 'index'])->name('account.tutor');
    Route::post('/account/tutor', [TutorController::class, 'apply'])->middleware('throttle:5,1,tutor-apply')->name('account.tutor.apply');
    // Pendências pedidas pela equipe (troca de nome, advertência, 2FA).
    Route::controller(AccountRequirementController::class)->group(function () {
        Route::get('/account/pending', 'index')->name('account.requirements');
        Route::post('/account/pending/{requirement}/acknowledge', 'acknowledge')->whereNumber('requirement')->name('account.requirements.acknowledge');
        Route::get('/account/pending/{requirement}/rename', 'rename')->whereNumber('requirement')->name('account.requirements.rename');
        Route::post('/account/pending/{requirement}/rename', 'updateName')->whereNumber('requirement')->middleware('throttle:10,1,character-rename')->name('account.requirements.rename.update');
    });
    Route::get('/account/connections', [ConnectionController::class, 'index'])->name('account.connections');
    Route::delete('/account/connections/{provider}', [ConnectionController::class, 'destroy'])->name('account.connections.destroy');
    // Oculto e principal: aparecem na lista "Select Character" do client.
    Route::post('/account/characters/{player}/hidden', [AccountController::class, 'toggleHidden'])->whereNumber('player')->name('account.characters.hidden');
    Route::post('/account/characters/{player}/main', [AccountController::class, 'setMain'])->whereNumber('player')->name('account.characters.main');
    // Personagens
    Route::get('/account/characters/create', [CharacterController::class, 'create'])->name('account.characters.create');
    Route::post('/account/characters', [CharacterController::class, 'store'])->middleware('throttle:10,1,character-create')->name('account.characters.store');
    Route::get('/account/characters/{player}/edit', [CharacterController::class, 'edit'])->whereNumber('player')->name('account.characters.edit');
    Route::put('/account/characters/{player}', [CharacterController::class, 'update'])->whereNumber('player')->name('account.characters.update');
    Route::put('/account/characters/{player}/achievements', [CharacterController::class, 'achievements'])->whereNumber('player')->name('account.characters.achievements');
    Route::get('/account/characters/{player}/delete', [CharacterController::class, 'delete'])->whereNumber('player')->name('account.characters.delete');
    Route::post('/account/characters/{player}/delete/cancel', [CharacterController::class, 'cancelDeletion'])->whereNumber('player')->name('account.characters.delete.cancel');
    Route::delete('/account/characters/{player}', [CharacterController::class, 'destroy'])->whereNumber('player')->middleware(['throttle:6,1,account-password', 'not-frozen'])->name('account.characters.destroy');

    // Tickets de suporte
    Route::get('/support', [TicketController::class, 'index'])->name('support');
    Route::get('/account/tickets', fn () => redirect()->route('support'))->name('account.tickets');
    Route::get('/account/tickets/create', [TicketController::class, 'create'])->name('account.tickets.create');
    Route::post('/account/tickets', [TicketController::class, 'store'])->middleware('throttle:5,1,ticket-create')->name('account.tickets.store');
    Route::get('/account/tickets/{ticket}', [TicketController::class, 'show'])->whereNumber('ticket')->name('account.tickets.show');
    Route::post('/account/tickets/{ticket}/reply', [TicketController::class, 'reply'])->whereNumber('ticket')->middleware('throttle:10,1,ticket-reply')->name('account.tickets.reply');
    Route::get('/account/tickets/{ticket}/attachments/{attachment}', [TicketController::class, 'attachment'])->whereNumber(['ticket', 'attachment'])->name('account.tickets.attachment');
    Route::post('/account/tickets/{ticket}/close', [TicketController::class, 'close'])->whereNumber('ticket')->name('account.tickets.close');
    Route::post('/account/tickets/{ticket}/rate', [TicketController::class, 'rate'])->whereNumber('ticket')->name('account.tickets.rate');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
});

// Páginas do menu ainda não implementadas: mostram "em breve" até virarem controllers reais.
$implemented = ['/bans', '/polls', '/bazaar', '/bazaar/history', '/team', '/legal', '/support', '/killstats', '/deaths', '/guilds', '/guild-wars', '/news', '/changelog', '/events', '/highscores', '/characters', '/serverinfo', '/vip', '/guide', '/download', '/recover', '/register'];
foreach (config('ot.menu') as $items) {
    foreach ($items as $item) {
        if (in_array($item['href'], $implemented, true) || ($item['external'] ?? false) || ($item['auth'] ?? false)) {
            continue;
        }
        Route::get($item['href'], fn () => view('pages.soon', ['title' => $item['label']]))->name('soon.'.Str::slug($item['href']));
    }
}

Route::middleware('auth')->group(function () {
    Route::get('/shop', [ShopController::class, 'index'])->name('shop');
    Route::get('/shop/subscriptions', [ShopController::class, 'subscriptions'])->name('shop.subscriptions');
    Route::post('/shop/subscriptions/cancel', [ShopController::class, 'cancelSubscription'])->name('shop.subscriptions.cancel');
    Route::get('/shop/orders/{order}', [ShopController::class, 'done'])->whereNumber('order')->name('shop.done');
    Route::get('/shop/{product}', [ShopController::class, 'review'])->name('shop.review');
    Route::post('/shop/{product}', [ShopController::class, 'checkout'])->middleware(['throttle:10,1,shop-checkout', 'not-frozen'])->name('shop.checkout');
});
Route::post('/stripe/webhook', [ShopController::class, 'webhook'])->name('stripe.webhook');

// Painel da equipe: conta com cargo no site (ot:staff) e verificação em duas etapas ligada.
Route::prefix('admin')->name('admin.')->middleware(['auth', 'can:admin.access', EnsureStaffTwoFactor::class, 'throttle:120,1,admin'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/players', [AdminPlayerController::class, 'index'])->name('players');
    Route::get('/players/{account}', [AdminPlayerController::class, 'show'])->whereNumber('account')->name('players.show');
    Route::get('/items', [AdminItemSearchController::class, 'index'])->name('items');
    Route::controller(AdminGuildModerationController::class)->group(function () {
        Route::get('/guilds', 'index')->name('guilds');
        Route::get('/guilds/{guild}', 'show')->whereNumber('guild')->name('guilds.show');
        Route::post('/guilds/{guild}/clear/{field}', 'clearText')->whereNumber('guild')->whereIn('field', ['description', 'motd'])->name('guilds.clear');
        Route::post('/guilds/{guild}/logo/remove', 'removeLogo')->whereNumber('guild')->name('guilds.logo.remove');
        Route::post('/guilds/{guild}/lock', 'lock')->whereNumber('guild')->name('guilds.lock');
        Route::post('/guilds/{guild}/rename', 'rename')->whereNumber('guild')->name('guilds.rename');
        Route::post('/guilds/{guild}/dissolve', 'dissolve')->whereNumber('guild')->name('guilds.dissolve');
    });
    Route::controller(AdminHouseController::class)->group(function () {
        Route::get('/houses', 'index')->name('houses');
        Route::get('/houses/{house}', 'show')->whereNumber('house')->name('houses.show');
        Route::post('/houses/{house}/evict', 'evict')->whereNumber('house')->name('houses.evict');
        Route::post('/houses/{house}/transfer', 'transfer')->whereNumber('house')->name('houses.transfer');
        Route::post('/houses/{house}/cancel', 'cancel')->whereNumber('house')->name('houses.cancel');
    });
    Route::get('/search', AdminSearchController::class)->name('search');
    Route::post('/players/{account}/freeze', [AdminAccountFreezeController::class, 'store'])->whereNumber('account')->name('players.freeze');
    Route::get('/freezes', [AdminAccountFreezeController::class, 'index'])->name('freezes');
    Route::get('/bans', [AdminPunishmentController::class, 'index'])->name('bans');
    Route::controller(AdminSupportActionController::class)->prefix('/players/{account}/support')->whereNumber(['account', 'player'])->name('players.support.')->group(function () {
        Route::post('/sessions', 'endSessions')->name('sessions');
        Route::post('/password', 'passwordReset')->middleware('throttle:6,1,admin-password-reset')->name('password');
        Route::post('/two-factor', 'disableTwoFactor')->name('two-factor');
        Route::post('/email', 'changeEmail')->name('email');
        Route::post('/account-deletion', 'cancelAccountDeletion')->name('account-deletion');
        Route::post('/characters/{player}/rename', 'rename')->name('rename');
        Route::post('/characters/{player}/temple', 'temple')->name('temple');
        Route::post('/characters/{player}/deletion', 'cancelCharacterDeletion')->name('deletion');
    });
    Route::controller(AdminItemBackupController::class)->prefix('/players/{account}/characters/{player}/items')->whereNumber(['account', 'player', 'copy', 'restore'])->name('players.items')->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store')->middleware('throttle:10,1,item-copy')->name('.copy');
        Route::get('/{copy}', 'show')->name('.show');
        Route::post('/{copy}/restore', 'restore')->name('.restore');
        Route::post('/undo/{restore}', 'undo')->name('.undo');
    });
    Route::post('/players/{account}/notes', [AdminAccountNoteController::class, 'store'])->whereNumber('account')->name('players.notes.store');
    Route::post('/notes/{note}/pin', [AdminAccountNoteController::class, 'pin'])->whereNumber('note')->name('notes.pin');
    Route::delete('/notes/{note}', [AdminAccountNoteController::class, 'destroy'])->whereNumber('note')->name('notes.destroy');
    Route::get('/worlds/health', [AdminWorldHealthController::class, 'index'])->name('worlds');
    Route::middleware('can:staff.manage')->group(function () {
        Route::get('/alerts', [AdminDiscordAlertController::class, 'index'])->name('alerts');
        Route::post('/alerts/test', [AdminDiscordAlertController::class, 'test'])->middleware('throttle:5,1,admin-alert-test')->name('alerts.test');
    });
    Route::get('/reports', [AdminReportQueueController::class, 'index'])->name('reports');
    Route::get('/reports/case', [AdminReportQueueController::class, 'show'])->name('reports.show');
    Route::post('/reports/resolve', [AdminReportQueueController::class, 'resolve'])->name('reports.resolve');
    Route::post('/bans/ip', [AdminPunishmentController::class, 'banIp'])->name('bans.ip');
    Route::get('/names', [AdminForbiddenNameController::class, 'index'])->name('names');
    Route::post('/names', [AdminForbiddenNameController::class, 'store'])->name('names.store');
    Route::delete('/names/{name}', [AdminForbiddenNameController::class, 'destroy'])->whereNumber('name')->name('names.destroy');
    Route::post('/bans/ip/{ip}/remove', [AdminPunishmentController::class, 'unbanIp'])->whereNumber('ip')->name('bans.ip.remove');
    Route::post('/players/{account}/ban', [AdminPunishmentController::class, 'banAccount'])->whereNumber('account')->name('players.ban');
    Route::post('/players/{account}/unban', [AdminPunishmentController::class, 'unbanAccount'])->whereNumber('account')->name('players.unban');
    Route::post('/players/{account}/namelock', [AdminPunishmentController::class, 'namelock'])->whereNumber('account')->name('players.namelock');
    Route::post('/namelocks/{player}/remove', [AdminPunishmentController::class, 'removeNamelock'])->whereNumber('player')->name('namelocks.remove');
    Route::post('/players/{account}/requirements', [AdminAccountRequirementController::class, 'store'])->whereNumber('account')->name('players.requirements.store');
    Route::get('/requirements', [AdminAccountRequirementController::class, 'index'])->name('requirements');
    Route::post('/requirements/{requirement}/cancel', [AdminAccountRequirementController::class, 'cancel'])->whereNumber('requirement')->name('requirements.cancel');
    Route::post('/freezes/{freeze}/lift', [AdminAccountFreezeController::class, 'lift'])->whereNumber('freeze')->name('freezes.lift');
    Route::middleware('can:news.manage')->controller(AdminNewsController::class)->group(function () {
        Route::get('/news', 'index')->name('news');
        Route::get('/news/create', 'create')->name('news.create');
        Route::post('/news', 'store')->name('news.store');
        Route::get('/news/{news}/edit', 'edit')->whereNumber('news')->name('news.edit');
        Route::get('/news/{news}/preview', 'preview')->whereNumber('news')->name('news.preview');
        Route::put('/news/{news}', 'update')->whereNumber('news')->name('news.update');
        Route::delete('/news/{news}', 'destroy')->whereNumber('news')->name('news.destroy');
    });
    Route::middleware('can:news.manage')->controller(AdminChangelogController::class)->group(function () {
        Route::get('/changelog', 'index')->name('changelog');
        Route::get('/changelog/create', 'create')->name('changelog.create');
        Route::post('/changelog', 'store')->name('changelog.store');
        Route::get('/changelog/{changelog}/edit', 'edit')->whereNumber('changelog')->name('changelog.edit');
        Route::put('/changelog/{changelog}', 'update')->whereNumber('changelog')->name('changelog.update');
        Route::delete('/changelog/{changelog}', 'destroy')->whereNumber('changelog')->name('changelog.destroy');
    });
    Route::middleware('can:polls.manage')->controller(AdminPollController::class)->group(function () {
        Route::get('/polls', 'index')->name('polls');
        Route::get('/polls/create', 'create')->name('polls.create');
        Route::post('/polls', 'store')->name('polls.store');
        Route::get('/polls/{poll}', 'show')->whereNumber('poll')->name('polls.show');
        Route::get('/polls/{poll}/edit', 'edit')->whereNumber('poll')->name('polls.edit');
        Route::put('/polls/{poll}', 'update')->whereNumber('poll')->name('polls.update');
        Route::post('/polls/{poll}/close', 'close')->whereNumber('poll')->name('polls.close');
        Route::delete('/polls/{poll}', 'destroy')->whereNumber('poll')->name('polls.destroy');
    });
    Route::middleware('can:tickets.reply')->controller(AdminTicketController::class)->group(function () {
        Route::get('/tickets', 'index')->name('tickets');
        // Cada ticket também passa pela TicketPolicy (Doações e Contestações pedem permissão a mais).
        Route::middleware('can:manage,ticket')->group(function () {
            Route::get('/tickets/{ticket}', 'show')->whereNumber('ticket')->name('tickets.show');
            Route::post('/tickets/{ticket}/reply', 'reply')->whereNumber('ticket')->name('tickets.reply');
            Route::post('/tickets/{ticket}/status', 'status')->whereNumber('ticket')->name('tickets.status');
            Route::post('/tickets/{ticket}/assign', 'assign')->whereNumber('ticket')->name('tickets.assign');
            Route::post('/tickets/{ticket}/category', 'category')->whereNumber('ticket')->name('tickets.category');
            Route::post('/tickets/{ticket}/priority', 'priority')->whereNumber('ticket')->name('tickets.priority');
            Route::post('/tickets/{ticket}/merge', 'merge')->whereNumber('ticket')->name('tickets.merge');
            Route::post('/tickets/{ticket}/issue', 'issue')->whereNumber('ticket')->name('tickets.issue');
            Route::get('/tickets/{ticket}/attachments/{attachment}', 'attachment')->whereNumber(['ticket', 'attachment'])->name('tickets.attachment');
        });
    });
    Route::middleware('can:staff.manage')->controller(StaffController::class)->group(function () {
        Route::get('/staff', 'index')->name('staff');
        Route::post('/staff', 'store')->name('staff.store');
        Route::get('/staff/{member}/edit', 'edit')->whereNumber('member')->name('staff.edit');
        Route::put('/staff/{member}', 'update')->whereNumber('member')->name('staff.update');
        Route::put('/staff/{member}/permissions', 'updatePermissions')->whereNumber('member')->name('staff.permissions');
        Route::delete('/staff/{member}', 'destroy')->whereNumber('member')->name('staff.destroy');
    });
    Route::middleware('can:payments.view')->group(function () {
        Route::get('/payments', [AdminPaymentController::class, 'index'])->name('payments');
        Route::get('/payments/export', [AdminPaymentController::class, 'export'])->name('payments.export');
        Route::get('/business', [AdminBusinessReportController::class, 'index'])->name('business');
        Route::get('/business/export', [AdminBusinessReportController::class, 'export'])->name('business.export');
        Route::get('/payments/{order}', [AdminPaymentController::class, 'show'])->whereNumber('order')->name('payments.show');
        Route::post('/payments/{order}/credit', [AdminPaymentController::class, 'credit'])->whereNumber('order')->middleware('can:coins.manage')->name('payments.credit');
        Route::get('/coins', [AdminCoinController::class, 'index'])->name('coins');
        Route::get('/economy', [AdminEconomyController::class, 'index'])->name('economy');
        Route::get('/fraud', [AdminFraudAlertController::class, 'index'])->name('fraud');
        Route::post('/fraud/scan', [AdminFraudAlertController::class, 'scan'])->middleware('throttle:6,1,admin-fraud-scan')->name('fraud.scan');
        Route::post('/fraud/{alert}/close', [AdminFraudAlertController::class, 'close'])->whereNumber('alert')->name('fraud.close');
        Route::get('/coins/export', [AdminCoinController::class, 'export'])->name('coins.export');
        Route::get('/coins/lookup', [AdminCoinController::class, 'lookup'])->middleware('can:coins.manage')->name('coins.lookup');
        Route::post('/coins/adjust', [AdminCoinController::class, 'adjust'])->middleware('can:coins.manage')->name('coins.adjust');
        Route::get('/coins/approvals', [AdminCoinApprovalController::class, 'index'])->name('coins.approvals');
        Route::post('/coins/approvals/{approval}/approve', [AdminCoinApprovalController::class, 'approve'])->whereNumber('approval')->name('coins.approvals.approve');
        Route::post('/coins/approvals/{approval}/reject', [AdminCoinApprovalController::class, 'reject'])->whereNumber('approval')->name('coins.approvals.reject');
        Route::post('/coins/approvals/{approval}/cancel', [AdminCoinApprovalController::class, 'cancel'])->whereNumber('approval')->name('coins.approvals.cancel');
    });
    Route::middleware('can:codes.manage')->controller(AdminGameCodeController::class)->group(function () {
        Route::get('/codes', 'index')->name('codes');
        Route::post('/codes', 'store')->name('codes.store');
        Route::get('/codes/export', 'export')->name('codes.export');
        Route::post('/codes/{code}', 'update')->whereNumber('code')->name('codes.update');
        Route::get('/codes/{code}', 'show')->whereNumber('code')->name('codes.show');
        Route::post('/codes/{code}/disable', 'disable')->whereNumber('code')->name('codes.disable');
    });
    Route::middleware('can:bazaar.view')->controller(AdminBazaarController::class)->group(function () {
        Route::get('/bazaar', 'index')->name('bazaar');
        Route::get('/bazaar/export', 'export')->name('bazaar.export');
        Route::get('/bazaar/{auction}', 'show')->whereNumber('auction')->name('bazaar.show');
    });
    Route::middleware('can:partners.manage')->controller(AdminPartnerController::class)->group(function () {
        Route::get('/partners', 'index')->name('partners');
        Route::post('/partners/{application}', 'decide')->whereNumber('application')->name('partners.decide');
    });
    Route::middleware('can:partners.manage')->controller(AdminTutorController::class)->group(function () {
        Route::get('/tutors', 'index')->name('tutors');
        Route::post('/tutors/{application}', 'decide')->whereNumber('application')->name('tutors.decide');
    });
    Route::middleware('can:news.manage')->controller(AdminSiteNoticeController::class)->group(function () {
        Route::get('/notices', 'index')->name('notices');
        Route::post('/notices', 'store')->name('notices.store');
        Route::put('/notices/{notice}', 'update')->whereNumber('notice')->name('notices.update');
        Route::post('/notices/{notice}/end', 'end')->whereNumber('notice')->name('notices.end');
        Route::delete('/notices/{notice}', 'destroy')->whereNumber('notice')->name('notices.destroy');
    });
    Route::middleware('can:news.manage')->controller(ScheduledEventController::class)->group(function () {
        Route::get('/schedule', 'index')->name('schedule');
        Route::post('/schedule', 'store')->name('schedule.store');
        Route::put('/schedule/{event}', 'update')->whereNumber('event')->name('schedule.update');
        Route::post('/schedule/{event}/end', 'end')->whereNumber('event')->name('schedule.end');
        Route::delete('/schedule/{event}', 'destroy')->whereNumber('event')->name('schedule.destroy');
    });
    Route::middleware('can:tickets.reply')->controller(TicketReplyController::class)->group(function () {
        Route::get('/ticket-replies', 'index')->name('ticket-replies');
        Route::post('/ticket-replies', 'store')->name('ticket-replies.store');
        Route::put('/ticket-replies/{reply}', 'update')->whereNumber('reply')->name('ticket-replies.update');
        Route::delete('/ticket-replies/{reply}', 'destroy')->whereNumber('reply')->name('ticket-replies.destroy');
    });

    Route::middleware('can:tickets.reply')->controller(AdminKnownIssueController::class)->group(function () {
        Route::get('/known-issues', 'index')->name('known-issues');
        Route::post('/known-issues', 'store')->name('known-issues.store');
        Route::put('/known-issues/{issue}', 'update')->whereNumber('issue')->name('known-issues.update');
        Route::post('/known-issues/{issue}/resolve', 'resolve')->whereNumber('issue')->name('known-issues.resolve');
        Route::delete('/known-issues/{issue}', 'destroy')->whereNumber('issue')->name('known-issues.destroy');
    });
    Route::middleware('can:tickets.reply')->controller(AdminCrashReportController::class)->group(function () {
        Route::get('/crash-reports', 'index')->name('crash-reports');
        Route::get('/crash-reports/{report}', 'show')->whereNumber('report')->name('crash-reports.show');
        Route::delete('/crash-reports/{report}', 'destroy')->whereNumber('report')->name('crash-reports.destroy');
    });
    Route::get('/audit', [AuditLogController::class, 'index'])->middleware('can:audit.view')->name('audit');
    Route::get('/support/performance', [AdminSupportPerformanceController::class, 'index'])->middleware('can:audit.view')->name('support.performance');
    Route::get('/audit/export', [AuditLogController::class, 'export'])->middleware('can:audit.view')->name('audit.export');
});

// Catálogo de componentes de interface: só em desenvolvimento (APP_ENV=local).
if (app()->environment('local')) {
    Route::view('/dev/ui', 'dev.ui')->name('dev.ui');
}
