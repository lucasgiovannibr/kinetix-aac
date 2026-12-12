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
use App\Support\Punishments;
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

        // 2FA: sem token, o client recebe o código 6 e abre o campo do autenticador. No 2FA por e-mail,
        // é nesse momento que o código é enviado (no máximo um envio por minuto).
        if ($method = TwoFactor::method($account->id)) {
            $token = trim((string) $request->input('token', ''));
            if ($token === '') {
                if ($method === 'email') {
                    TwoFactor::sendEmailCode($account, 'login');
                }

                return $this->error(6, $method === 'email'
                    ? 'Two-factor token required for authentication. A code was sent to your email.'
                    : 'Two-factor token required for authentication.');
            }
            if (! TwoFactor::check($account, $token)) {
                AccountEvent::record($account->id, 'code_failed', 'No client do jogo.');

                return $this->error(6, 'Two-factor token is not correct.');
            }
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

        AccountEvent::record($account->id, 'game_login');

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
                    'tutorial' => false,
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
                ])->all(),
            ],
            'session' => $this->session($account, $password),
        ]);
    }

    private function session(Account $account, string $password): array
    {
        $now = time();
        $cfg = config('ot.client');

        $premiumUntil = 0;
        if ($account->premdays > 0) {
            $premiumUntil = ($account->lastday > 0 ? (int) $account->lastday : $now) + $account->premdays * 86400;
        }
        $isPremium = $premiumUntil > $now || $cfg['free_premium'];

        return [
            'sessionkey' => $this->createSessionKey($account, $password),
            // Último login de qualquer personagem da conta (o Canary não guarda o da conta).
            'lastlogintime' => (int) Player::where('account_id', $account->id)->max('lastlogin'),
            'ispremium' => $isPremium,
            'premiumuntil' => $cfg['free_premium'] ? $now + 65535 * 86400 : $premiumUntil,
            'status' => $this->isBanned($account) ? 'suspended' : 'active',
            'returnernotification' => false,
            'showrewardnews' => false,
            'isreturner' => false,
            'fpstracking' => false,
            'optiontracking' => false,
            // O site já oferece recuperação por e-mail, então o client não precisa pedir outra.
            'recoverysetupcomplete' => true,
        ];
    }

    /**
     * authType "session": token aleatório; só o SHA-256 dele fica em account_sessions, e a senha
     * nunca chega ao servidor de jogo. authType "password": formato legado "login\nsenha".
     */
    private function createSessionKey(Account $account, string $password): string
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
            'expires' => time() + config('ot.client.session_ttl'),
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
