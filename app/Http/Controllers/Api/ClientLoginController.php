<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AccountEvent;
use App\Models\AccountFreeze;
use App\Models\Canary\Account;
use App\Models\Canary\BoostedBoss;
use App\Models\Canary\BoostedCreature;
use App\Models\Canary\Player;
use App\Models\Canary\PlayerOnline;
use App\Models\CharacterOption;
use App\Models\ScheduledEvent;
use App\Models\TempPassword;
use App\Support\AccountLookup;
use App\Support\CanaryWorld;
use App\Support\Compendium;
use App\Support\LoginConfirmation;
use App\Support\LoginDetector;
use App\Support\Punishments;
use App\Support\Returner;
use App\Support\TrustedDevices;
use App\Support\TwoFactor;
use App\Support\World;
use App\Support\Worlds;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Web service de login do client Tibia 13+ (equivalente ao `opentibiabr/login-server`).
 *
 * O client envia um POST JSON com um campo `type` (login, cacheinfo, eventschedule, boostedcreature…)
 * e espera sempre HTTP 200; falhas vão em {errorCode, errorMessage}.
 */
class ClientLoginController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        // O OTClient manda JSON rotulado como formulário em cacheinfo, eventschedule e boostedcreature.
        if (! $request->isJson() && is_array($body = json_decode($request->getContent(), true))) {
            $request->merge($body);
        }

        $response = $this->dispatchType($request);

        // O HTTP do OTClient não lê o corpo sem Content-Length, e o `artisan serve` não o envia sozinho.
        $response->headers->set('Content-Length', (string) strlen($response->getContent()));

        return $response;
    }

    private function dispatchType(Request $request): JsonResponse
    {
        $type = (string) $request->input('type', '');

        try {
            return match ($type) {
                'login' => $this->login($request),
                'cacheinfo' => $this->cacheInfo(),
                'eventschedule' => $this->eventSchedule(),
                'boostedcreature' => $this->boostedCreature(),
                // Compendium do client (notícias marcadas no painel). Leitura não é guardada por conta.
                'news' => response()->json(Compendium::payload()),
                'newsviewed' => response()->json(['success' => true]),
                default => $this->serviceError(3002, 'UNSUPPORTED_REQUEST_TYPE'),
            };
        } catch (Throwable $e) {
            report($e);

            return $this->serviceError(2001, 'DATABASE_UNAVAILABLE');
        }
    }

    private function login(Request $request): JsonResponse
    {
        $login = trim((string) $request->input('email', ''));
        $password = (string) $request->input('password', '');

        $account = $login === ''
            ? null
            : Account::where('email', $login)->orWhere('name', $login)->first();

        // Hash calculado mesmo sem conta, para não revelar por tempo de resposta se ela existe.
        $valid = $account
            ? $account->checkPassword($password)
            : ! hash_equals(Account::hashPassword('x'), Account::hashPassword($password));

        // Senha temporária gerada no site (Gerenciar Conta > Senha Temporária). Só com authType "session":
        // no modo "password" o servidor de jogo confere a senha da conta e recusaria a temporária.
        if ($account && ! $valid && config('ot.client.auth_type') === 'session') {
            $valid = TempPassword::check($account->id, $password);
        }

        if (! $account || ! $valid) {
            if ($account) {
                AccountEvent::record($account->id, 'login_failed', 'Senha errada no client do jogo.');
            }

            return $this->error(3, 'Account email or password is not correct.');
        }

        // Verificação em duas etapas e aparelho novo. Um `trusteddevicetoken` válido (caixa "Trusted Device" do
        // client 15.40) dispensa as duas por 30 dias.
        $trustedToken = trim((string) $request->input('trusteddevicetoken', ''));
        $trusted = $trustedToken !== '' && TrustedDevices::check($account->id, $trustedToken);
        $verified = false;
        if (! $trusted && ($answer = $this->secondFactor($request, $account)) !== null) {
            if ($answer instanceof JsonResponse) {
                return $answer;
            }
            $verified = true;
        }

        // Conta congelada para análise (só depois da senha e da 2FA, para não contar a estranhos que a conta existe).
        if (AccountFreeze::activeFor($account->id)?->blocksGame()) {
            return $this->error(3, 'Sua conta está em análise pela equipe e não pode entrar no jogo agora. Veja os detalhes em '.route('account').'.');
        }

        // IP banido pela equipe: o Canary também recusa na entrada do jogo, aqui o jogador já vê o motivo.
        $ip = (string) $request->ip();
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && ($ipBan = Punishments::activeIpBan(AccountLookup::ipValue($ip)))) {
            return $this->error(3, 'Seu IP está banido: '.($ipBan->reason ?: 'sem motivo informado').'.');
        }

        AccountEvent::record($account->id, 'game_login', $this->clientInfo($request));

        $players = Player::where('account_id', $account->id)
            ->where('deletion', 0)
            ->orderBy('name')
            ->get();

        // Até o Canary ter `world_id` nos personagens, todos ficam no mundo principal.
        $defaultWorldId = Worlds::default()->id;
        $options = CharacterOption::whereIn('player_id', $players->pluck('id'))->get()->keyBy('player_id');
        $rewardTaken = $this->dailyRewardTaken($players->pluck('id')->all());

        return response()->json([
            'devicecookie' => (string) $request->input('devicecookie', ''),
            'loginemail' => $login,
            'playdata' => [
                'characters' => $players->map(fn (Player $p) => [
                    'worldid' => $defaultWorldId,
                    'characterid' => $p->id,
                    // Lido pelo OTClient como 0 = recompensa já pega, 1 = disponível (characterlist.lua).
                    'dailyrewardstate' => in_array($p->id, $rewardTaken, true) ? 0 : 1,
                    'ishidden' => (bool) ($options[$p->id]->hidden ?? false),
                    'ismaincharacter' => (bool) ($options[$p->id]->main ?? false),
                    'ismale' => (int) $p->sex === 1,
                    'level' => (int) $p->level,
                    'name' => $p->name,
                    // O client toca o tutorial antes de entrar com este personagem; só vale até a primeira entrada.
                    'tutorial' => (bool) $p->istutorial && (int) $p->lastlogin === 0,
                    'vocation' => $p->vocation_name,
                    'outfitid' => (int) $p->looktype,
                    'addonsflags' => (int) $p->lookaddons,
                    'detailcolor' => (int) $p->lookfeet,
                    'headcolor' => (int) $p->lookhead,
                    'legscolor' => (int) $p->looklegs,
                    'torsocolor' => (int) $p->lookbody,
                ])->values(),
                'worlds' => Worlds::all()->map(fn (World $world) => [
                    'id' => $world->id,
                    'name' => $world->name,
                    'externaladdressprotected' => $world->host,
                    'externaladdressunprotected' => $world->host,
                    'externalportprotected' => $world->port,
                    'externalportunprotected' => $world->port,
                    'location' => $world->location,
                    'anticheatprotection' => false,
                    'previewstate' => 0,
                    'pvptype' => CanaryWorld::pvpType($world),
                    // 15.40 (client.exe): Store limitada; o Canary não tem. ('istournamentworld' não existe
                    // no client.exe 15.40 e não é mandado.)
                    'restrictedstore' => false,
                ])->all(),
            ],
            'session' => $this->session($account, $password, $request, $login, $verified),
        ]);
    }

    /**
     * Segunda etapa do login: código do app, código por e-mail ou código de aparelho novo.
     * Devolve null quando a conta não pede nada, true quando o código conferiu e a resposta de erro quando falta
     * ou está errado.
     *
     * Chaves do pedido e da resposta lidas do client.exe 15.40: `token`, `emailcode`, `emailcoderequest`,
     * `emailcoderequestsuccessful`, `haspendingcode`, `showresendbutton`, `deviceverificationcode`.
     * ASSUMED(15.40): o errorCode (6) e a chave `deviceverification` que separa a janela de aparelho novo não
     * aparecem no client.exe.
     */
    private function secondFactor(Request $request, Account $account): JsonResponse|bool|null
    {
        $method = TwoFactor::method($account->id);

        if ($method === 'email') {
            // O OTClient antigo mandava o código do e-mail em `token`.
            $code = trim((string) $request->input('emailcode', $request->input('token', '')));
            if ($request->boolean('emailcoderequest')) {
                $sent = TwoFactor::sendEmailCode($account, 'login');

                return $this->emailCodeError($account, $sent
                    ? 'A new login code was sent to your email address.'
                    : 'You have already requested an email code a few minutes ago! Please check your email account\'s spam/junk filter.',
                    ['emailcoderequestsuccessful' => $sent]);
            }
            if ($code === '') {
                TwoFactor::sendEmailCode($account, 'login');

                return $this->emailCodeError($account, 'Two-factor token required for authentication. A code was sent to your email.');
            }
            if (! TwoFactor::checkEmailCode($account, 'login', $code)) {
                AccountEvent::record($account->id, 'code_failed', 'No client do jogo.');

                return $this->emailCodeError($account, 'Two-factor token is not correct.');
            }

            return true;
        }

        if ($method !== null) {
            $token = trim((string) $request->input('token', ''));
            if ($token === '') {
                return $this->error(6, 'Two-factor token required for authentication.');
            }
            if (! TwoFactor::check($account, $token)) {
                AccountEvent::record($account->id, 'code_failed', 'No client do jogo.');

                return $this->error(6, 'Two-factor token is not correct.');
            }

            return true;
        }

        // O código chegou ao e-mail da conta: não pede também o de aparelho novo.
        if (LoginConfirmation::isNeeded($account)) {
            return $this->loginConfirmation($request, $account);
        }

        if (LoginDetector::needsDeviceVerification($account->id, $request->ip())) {
            $code = trim((string) $request->input('deviceverificationcode', ''));
            if ($code === '') {
                TwoFactor::sendEmailCode($account, 'device');

                return $this->deviceError($account, 'A device verification code was sent to your email.');
            }
            if (! TwoFactor::checkEmailCode($account, 'device', $code)) {
                AccountEvent::record($account->id, 'code_failed', 'Código de aparelho novo no client do jogo.');

                return $this->deviceError($account, 'The device verification code is not correct.');
            }

            return true;
        }

        return null;
    }

    /**
     * "Login Confirmation": conta parada há 12 meses. Devolve null quando o código confere. Chaves do client.exe:
     * `loginconfirmationtoken`, `loginconfirmationcoderequest`, `loginconfirmationmethod` ("emailPrimary",
     * "emailSecondary", "sms"), `loginconfirmationcode`, `loginconfirmationcoderequestsuccessful`, `primaryemail`,
     * `secondaryemail`, `haspendingcode`.
     */
    private function loginConfirmation(Request $request, Account $account): ?JsonResponse
    {
        $message = 'Due to prolonged inactivity, please confirm your login by choosing a method below:';
        $extra = [];
        $code = trim((string) $request->input('loginconfirmationcode', ''));
        if ($request->boolean('loginconfirmationcoderequest')) {
            [$sent, $message] = LoginConfirmation::send($account, (string) $request->input('loginconfirmationmethod', 'emailPrimary'));
            $extra = ['loginconfirmationcoderequestsuccessful' => $sent];
        } elseif ($code !== '') {
            $wrong = LoginConfirmation::check($account, (string) $request->input('loginconfirmationtoken', ''), $code);
            if ($wrong === null) {
                return null;
            }
            AccountEvent::record($account->id, 'code_failed', 'Confirmação de login no client do jogo.');
            $message = $wrong;
        }

        return response()->json([
            'errorCode' => 6,
            'errorMessage' => $message,
            'loginconfirmationtoken' => LoginConfirmation::token($account),
            'primaryemail' => LoginConfirmation::mask((string) $account->email),
            'secondaryemail' => '',
            'haspendingcode' => LoginConfirmation::hasPendingCode($account),
        ] + $extra);
    }

    private function emailCodeError(Account $account, string $message, array $extra = []): JsonResponse
    {
        return response()->json([
            'errorCode' => 6,
            'errorMessage' => $message,
            'haspendingcode' => TwoFactor::hasPendingEmailCode($account, 'login'),
            'showresendbutton' => true,
        ] + $extra);
    }

    private function deviceError(Account $account, string $message): JsonResponse
    {
        return response()->json([
            'errorCode' => 6,
            'errorMessage' => $message,
            // ASSUMED(15.40): marca da janela "Device Verification Code Required".
            'deviceverification' => true,
            'haspendingcode' => TwoFactor::hasPendingEmailCode($account, 'device'),
        ]);
    }

    /** Dados do client mandados no pedido (15.40: clienttype, clientversion, operatingsystem, assetversion). */
    private function clientInfo(Request $request): ?string
    {
        $parts = array_filter([
            mb_substr(trim((string) $request->input('clienttype', '')), 0, 32),
            mb_substr(trim((string) $request->input('clientversion', '')), 0, 32),
            ($os = mb_substr(trim((string) $request->input('operatingsystem', '')), 0, 64)) !== '' ? "({$os})" : '',
        ], fn (string $part) => $part !== '');

        return $parts === [] ? null : 'Client: '.implode(' ', $parts);
    }

    /**
     * Leilões de personagem ganhos pela conta e ainda sem pagamento (status 2 em character_auctions): a janela
     * "Character Auction Won" do client. 15.40 (client.exe): lista de {name, dueamount, duetimestamp}.
     *
     * @return list<array{name: string, dueamount: int, duetimestamp: int}>
     */
    private function characterTradePayments(Account $account): array
    {
        return rescue(fn () => DB::connection('canary')->table('character_auctions')
            ->join('players', 'players.id', '=', 'character_auctions.player_id')
            ->where('character_auctions.bidder_account_id', $account->id)
            ->where('character_auctions.status', 2)
            ->where(fn ($q) => $q->where('character_auctions.payment_due_at', 0)->orWhere('character_auctions.payment_due_at', '>', time()))
            ->orderBy('character_auctions.payment_due_at')
            ->get(['players.name', 'character_auctions.current_bid', 'character_auctions.payment_due_at'])
            ->map(fn (object $row) => [
                'name' => (string) $row->name,
                'dueamount' => (int) $row->current_bid,
                'duetimestamp' => (int) $row->payment_due_at,
            ])->values()->all(), [], false);
    }

    private function session(Account $account, string $password, Request $request, string $login, bool $verified): array
    {
        $now = time();
        $cfg = config('ot.client');

        $premiumUntil = 0;
        if ($account->premdays > 0) {
            $premiumUntil = ($account->lastday > 0 ? (int) $account->lastday : $now) + $account->premdays * 86400;
        }
        $isPremium = $premiumUntil > $now || $cfg['free_premium'];

        // Último login de qualquer personagem da conta (o Canary não guarda o da conta).
        $lastLogin = (int) Player::where('account_id', $account->id)->max('lastlogin');
        $returner = Returner::forAccount($account->id, $lastLogin);

        // 15.40 (client.exe): `stayloggedin` ("Stay Logged In for Session") alonga a validade do sessionkey; sem ele,
        // vale a de sempre (ot.client.session_ttl).
        $stayLogged = $request->boolean('stayloggedin');

        $session = [
            'sessionkey' => $this->createSessionKey($account, $password, $stayLogged),
            'lastlogintime' => $lastLogin,
            'ispremium' => $isPremium,
            'premiumuntil' => $cfg['free_premium'] ? $now + 65535 * 86400 : $premiumUntil,
            // 15.40 (client.exe): "active", "frozen" ou "suspended". Congelada só na economia ainda entra no jogo.
            'status' => $this->isBanned($account) ? 'suspended' : (AccountFreeze::activeFor($account->id) ? 'frozen' : 'active'),
            'returnernotification' => $returner['returnernotification'],
            'showrewardnews' => false,
            'isreturner' => $returner['isreturner'],
            'fpstracking' => false,
            'optiontracking' => false,
            // O site já oferece recuperação por e-mail, então o client não precisa pedir outra.
            'recoverysetupcomplete' => true,
            'loginemail' => $login,
            'charactertradepayments' => $this->characterTradePayments($account),
        ];

        // Depois de um código certo, um token de aparelho confiável. O client só o guarda com "Trusted Device"
        // marcado. ASSUMED(15.40): a chave sai na sessão.
        if ($verified && ($trusted = TrustedDevices::issue($account->id)) !== null) {
            $session['trusteddevicetoken'] = $trusted;
        }

        return $session;
    }

    /**
     * authType "session": token aleatório; só o SHA-256 dele fica em account_sessions, e a senha
     * nunca chega ao servidor de jogo. authType "password": formato legado "login\nsenha".
     */
    private function createSessionKey(Account $account, string $password, bool $stayLogged = false): string
    {
        if (config('ot.client.auth_type') !== 'session') {
            return ($account->email ?: $account->name)."\n".$password;
        }

        $key = bin2hex(random_bytes(32));
        $sessions = DB::connection('canary')->table('account_sessions');

        $sessions->where('account_id', $account->id)->where('expires', '<', time())->delete();
        DB::connection('canary')->table('account_sessions')->insert([
            'id' => hash('sha256', $key),
            'account_id' => $account->id,
            'expires' => time() + ($stayLogged ? (int) config('ot.client.session_ttl_stay_logged') : (int) config('ot.client.session_ttl')),
        ]);

        return $key;
    }

    /** Banimento ativo em `account_bans` (expires_at 0 = permanente), como o IOBan do Canary. */
    private function isBanned(Account $account): bool
    {
        $ban = DB::connection('canary')->table('account_bans')->where('account_id', $account->id)->first();

        return $ban && ((int) $ban->expires_at === 0 || (int) $ban->expires_at > time());
    }

    /**
     * Personagens que já pegaram a recompensa diária desde o último server save: mesma regra do
     * `DailyReward.isRewardTaken` do Canary (storage do jogador 13412 igual ao global 14110).
     * O Canary só grava os storages ao salvar o jogador, então um personagem online pode estar atrasado.
     *
     * @param  int[]  $playerIds
     * @return int[]
     */
    private function dailyRewardTaken(array $playerIds): array
    {
        $cfg = config('ot.client.daily_reward');
        $lastSave = DB::connection('canary')->table('global_storage')
            ->where('key', (string) $cfg['global_last_server_save'])->value('value');

        if ($lastSave === null || $playerIds === []) {
            return [];
        }

        return DB::connection('canary')->table('player_storage')
            ->whereIn('player_id', $playerIds)
            ->where('key', $cfg['player_claimed_server_save'])
            ->where('value', (int) $lastSave)
            ->pluck('player_id')->map(fn ($id) => (int) $id)->all();
    }

    private function cacheInfo(): JsonResponse
    {
        return response()->json([
            'playersonline' => PlayerOnline::count(),
            'twitchstreams' => 0,
            'twitchviewer' => 0,
            'gamingyoutubestreams' => 0,
            'gamingyoutubeviewer' => 0,
        ]);
    }

    private function boostedCreature(): JsonResponse
    {
        return response()->json([
            'boostedcreature' => true,
            'creatureraceid' => (int) (BoostedCreature::orderByDesc('date')->first()?->raceid ?? 0),
            'bossraceid' => (int) (BoostedBoss::orderByDesc('date')->first()?->raceid ?? 0),
        ]);
    }

    /** Eventos do events.json do Canary e da agenda da equipe, no formato do client. */
    private function eventSchedule(): JsonResponse
    {
        $path = config('ot.client.events_json');
        $events = [];

        if ($path && is_file($path)) {
            $json = json_decode((string) file_get_contents($path), true);
            foreach ($json['events'] ?? [] as $e) {
                $events[] = [
                    'name' => $e['name'] ?? '',
                    'description' => $e['description'] ?? '',
                    'startdate' => $this->parseDate($e['startdate'] ?? null),
                    'enddate' => $this->parseDate($e['enddate'] ?? null),
                    'colordark' => $e['colors']['colordark'] ?? '',
                    'colorlight' => $e['colors']['colorlight'] ?? '',
                    'displaypriority' => (int) ($e['details']['displaypriority'] ?? 0),
                    'isseasonal' => (bool) ($e['details']['isseasonal'] ?? false),
                    'specialevent' => (bool) ($e['details']['specialevent'] ?? false),
                ];
            }
        }

        // Agenda da equipe. Sem ela (banco fora), o client ainda recebe o events.json.
        $scheduled = rescue(fn () => ScheduledEvent::where('ends_at', '>=', now()->subMonths(2))->orderBy('starts_at')->limit(100)->get(), collect());
        foreach ($scheduled as $event) {
            [$dark, $light] = ScheduledEvent::CLIENT_COLORS[$event->type] ?? ScheduledEvent::CLIENT_COLORS['bonus'];
            $events[] = [
                'name' => $event->title.($event->worldLabel() ? " ({$event->worldLabel()})" : ''),
                'description' => trim($event->starts_at->format('d/m H:i').' - '.$event->ends_at->format('d/m H:i').'. '.$event->description),
                'startdate' => $event->starts_at->timestamp,
                'enddate' => $event->ends_at->timestamp,
                'colordark' => $dark,
                'colorlight' => $light,
                'displaypriority' => $event->isMaintenance() ? 10 : 5,
                'isseasonal' => $event->type === 'seasonal',
                'specialevent' => $event->type === 'special',
            ];
        }

        return response()->json(['eventlist' => $events, 'lastupdatetimestamp' => time()]);
    }

    /** Datas do events.json vêm como m/d/Y; retorna 0 se não der para converter. */
    private function parseDate(?string $value): int
    {
        if (! $value) {
            return 0;
        }

        foreach (['m/d/Y', 'Y-m-d'] as $format) {
            try {
                $date = Carbon::createFromFormat('!'.$format, $value);
                if ($date && $date->format($format) === $value) {
                    return $date->getTimestamp();
                }
            } catch (Throwable) {
                // tenta o próximo formato
            }
        }

        return 0;
    }

    private function error(int $code, string $message): JsonResponse
    {
        return response()->json(['errorCode' => $code, 'errorMessage' => $message]);
    }

    private function serviceError(int $code, string $name): JsonResponse
    {
        return $this->error($code, "Login service error. Please contact support. Error: {$name} (LS-{$code}).");
    }
}
