<?php

namespace App\Support;

use App\Models\AccountEvent;
use App\Models\Canary\Account;
use App\Models\FraudAlert;
use App\Models\StaffMember;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Locale;

/**
 * Regras de login suspeito do antifraude, sobre os acessos guardados em account_events. Limites em config('ot.fraud').
 *
 * O IP de casa muda o tempo todo, então o que conta é a rede (os dois primeiros números do IPv4, /32 no IPv6). Uma rede
 * só é "nova" quando a conta já tinha entrado antes por outra: conta sem histórico nunca gera alerta.
 */
class LoginDetector
{
    /** Janela olhada pelas regras de rede nova e país novo. */
    private const LOOKBACK_DAYS = 7;

    /** Tentativas recusadas em 24 h que tornam a conta suspeita para o código de aparelho novo. */
    private const SUSPICIOUS_FAILURES = 3;

    /** Mudanças que entregam a conta a quem entrou: evento => gravidade. */
    private const SENSITIVE = [
        'email_change' => 'danger', 'two_factor_off' => 'danger', 'recovery_key' => 'danger',
        'password_change' => 'warning', 'password_reset' => 'warning',
    ];

    /** @return array<string, int> regra => alertas novos */
    public static function run(): array
    {
        return [
            'account_takeover' => self::sensitiveChanges() + self::coinsSent(),
            'password_known' => self::passwordKnown(),
            'login_stuffing' => self::stuffing(),
            'login_attack' => self::attackedAccounts(),
            'staff_new_network' => self::staffNewNetworks(),
            'new_country' => self::newCountries(),
            'shared_login_ip' => self::sharedIps(),
        ];
    }

    /** Trocou senha, e-mail ou 2FA logo depois de aparecer numa rede em que a conta nunca tinha entrado. */
    private static function sensitiveChanges(): int
    {
        return self::recent(array_keys(self::SENSITIVE))->sum(function (AccountEvent $event) {
            if (! self::isNewNetwork($event->account_id, $event->ip, $event->created_at)) {
                return 0;
            }

            return self::raise('account_takeover', "event:{$event->id}", $event->account_id, self::SENSITIVE[$event->type],
                AccountEvent::TYPES[$event->type][0].' a partir de uma rede nova',
                ['O que mudou' => $event->detail ?? AccountEvent::TYPES[$event->type][0], 'Quando' => $event->created_at->format('d/m/Y H:i')] + self::origin($event));
        });
    }

    /** Transferiu coins para outro jogador quando o último acesso tinha vindo de uma rede nova. */
    private static function coinsSent(): int
    {
        return DB::connection('canary')->table('store_history')->where('description', 'like', Economy::TRANSFER_SENT)
            ->where('time', '>=', now()->subDays(self::LOOKBACK_DAYS)->timestamp)->get(['id', 'account_id', 'coin_amount', 'description', 'time'])
            ->sum(function (object $sent) {
                $at = Carbon::createFromTimestamp((int) $sent->time)->setTimezone(config('app.timezone'));
                $access = AccountEvent::successful()->where('account_id', $sent->account_id)->where('created_at', '<=', $at)
                    ->where('created_at', '>=', $at->copy()->subHours(self::hours()))->latest('created_at')->latest('id')->first();
                if (! $access || ! self::isNewNetwork($access->account_id, $access->ip, $access->created_at)) {
                    return 0;
                }
                $coins = DisplayNumber::format(abs((int) $sent->coin_amount));

                return self::raise('account_takeover', "transfer:{$sent->id}", (int) $sent->account_id, 'danger', "Transferiu {$coins} coins depois de entrar por uma rede nova",
                    ['Para' => substr($sent->description, strlen('You transferred this amount to ')), 'Quando' => $at->format('d/m/Y H:i')] + self::origin($access));
            });
    }

    /** Numa rede nova, acertou a senha e errou o código da 2FA: alguém já tem a senha desta conta. */
    private static function passwordKnown(): int
    {
        return self::recent(['code_failed'])->sum(fn (AccountEvent $event) => self::isNewNetwork($event->account_id, $event->ip, $event->created_at)
            ? self::raise('password_known', "account:{$event->account_id}:".self::network($event->ip), $event->account_id, 'warning',
                'Alguém acertou a senha numa rede nova, mas parou na verificação em duas etapas',
                ['Quando' => $event->created_at->format('d/m/Y H:i')] + self::origin($event))
            : 0);
    }

    /** Um IP errando a senha de muitas contas (lista de senhas vazadas) e as contas em que ele conseguiu entrar. */
    private static function stuffing(): int
    {
        $since = now()->subDay();
        $new = 0;
        $attackers = AccountEvent::whereIn('type', AccountEvent::FAILED)->where('created_at', '>=', $since)->whereNotNull('ip')
            ->groupBy('ip')->havingRaw('COUNT(DISTINCT account_id) >= ?', [(int) config('ot.fraud.stuffing_accounts')])
            ->selectRaw('ip, COUNT(DISTINCT account_id) as accounts, MIN(created_at) as first_at')->toBase()->get();

        foreach ($attackers as $attacker) {
            $new += self::raise('login_stuffing', "ip:{$attacker->ip}:".now()->format('Y-m-d'), null, 'warning',
                "O mesmo IP errou o login de {$attacker->accounts} contas em 24 horas", ['IP' => $attacker->ip, 'Contas tentadas' => (int) $attacker->accounts]);

            // Quem já entrava por este IP antes das tentativas (lan house, família) não conta como invadido.
            $before = AccountEvent::successful()->where('ip', $attacker->ip)->where('created_at', '<', $attacker->first_at)->distinct()->pluck('account_id');
            $new += AccountEvent::successful()->where('ip', $attacker->ip)->where('created_at', '>=', $attacker->first_at)->whereNotIn('account_id', $before)
                ->oldest('id')->get()->unique('account_id')
                ->sum(fn (AccountEvent $event) => self::raise('login_stuffing', "entered:{$event->account_id}:{$attacker->ip}", $event->account_id, 'danger',
                    'Login aceito de um IP que errou a senha de muitas contas', ['Quando' => $event->created_at->format('d/m/Y H:i'), 'Contas tentadas' => (int) $attacker->accounts] + self::origin($event)));
        }

        return $new;
    }

    /** Uma conta recebendo tentativas erradas de vários IPs. */
    private static function attackedAccounts(): int
    {
        return AccountEvent::whereIn('type', AccountEvent::FAILED)->where('created_at', '>=', now()->subDay())->whereNotNull('ip')
            ->groupBy('account_id')->havingRaw('COUNT(DISTINCT ip) >= ?', [(int) config('ot.fraud.attack_ips')])
            ->selectRaw('account_id, COUNT(DISTINCT ip) as ips')->toBase()->get()
            ->sum(fn (object $row) => self::raise('login_attack', "account:{$row->account_id}:".now()->format('Y-m-d'), (int) $row->account_id, 'warning',
                "{$row->ips} IPs diferentes erraram o login desta conta em 24 horas", ['IPs' => (int) $row->ips]));
    }

    /** Membro da equipe entrando por uma rede em que nunca tinha entrado. */
    private static function staffNewNetworks(): int
    {
        return self::recent(AccountEvent::SUCCESSFUL, StaffMember::pluck('account_id'))
            ->unique(fn (AccountEvent $event) => $event->account_id.'|'.self::network($event->ip))
            ->sum(fn (AccountEvent $event) => self::isNewNetwork($event->account_id, $event->ip, $event->created_at)
                ? self::raise('staff_new_network', "account:{$event->account_id}:".self::network($event->ip), $event->account_id, 'warning',
                    'Membro da equipe entrou por uma rede nova', ['Quando' => $event->created_at->format('d/m/Y H:i')] + self::origin($event))
                : 0);
    }

    /** País em que a conta nunca tinha entrado. Só funciona com ot.account_events.country_header configurado. */
    private static function newCountries(): int
    {
        return self::recent(AccountEvent::SUCCESSFUL)->whereNotNull('country')->unique(fn (AccountEvent $event) => "{$event->account_id}|{$event->country}")
            ->sum(function (AccountEvent $event) {
                $known = AccountEvent::successful()->where('account_id', $event->account_id)->where('id', '<', $event->id)->whereNotNull('country')->distinct()->pluck('country');
                if ($known->isEmpty() || $known->contains($event->country)) {
                    return 0;
                }

                return self::raise('new_country', "account:{$event->account_id}:{$event->country}", $event->account_id, 'warning',
                    'Entrou de um país novo: '.self::countryName($event->country),
                    ['Países anteriores' => $known->map(self::countryName(...))->implode(', '), 'Quando' => $event->created_at->format('d/m/Y H:i')] + self::origin($event));
            });
    }

    /** Muitas contas entrando pelo mesmo IP. Um alerta por IP e semana. */
    private static function sharedIps(): int
    {
        $since = now()->subDays(self::LOOKBACK_DAYS);

        return AccountEvent::successful()->where('created_at', '>=', $since)->whereNotNull('ip')
            ->groupBy('ip')->havingRaw('COUNT(DISTINCT account_id) >= ?', [(int) config('ot.fraud.shared_ip_accounts')])
            ->selectRaw('ip, COUNT(DISTINCT account_id) as accounts')->toBase()->get()
            ->sum(function (object $row) use ($since) {
                $ids = AccountEvent::successful()->where('ip', $row->ip)->where('created_at', '>=', $since)->distinct()->limit(20)->pluck('account_id');

                return self::raise('shared_login_ip', "ip:{$row->ip}:".now()->format('o-W'), null, 'info', "{$row->accounts} contas entraram pelo mesmo IP em ".self::LOOKBACK_DAYS.' dias',
                    ['IP' => $row->ip, 'Contas' => Account::whereIn('id', $ids)->orderBy('name')->pluck('name')->implode(', ').($row->accounts > $ids->count() ? '…' : '')]);
            });
    }

    /**
     * "Device Verification Code Required" do login do client 15.40. O texto oficial fala em atividade suspeita na
     * conta e em aparelho desconhecido: aqui, um alerta de login em aberto ou várias senhas erradas em 24 h, e uma
     * rede em que a conta nunca tinha entrado. ASSUMED(15.40): o oficial não publica o que conta como suspeito; por
     * isso fica desligado por padrão (ot.client.device_verification).
     */
    public static function needsDeviceVerification(int $accountId, ?string $ip): bool
    {
        if (! config('ot.client.device_verification')) {
            return false;
        }

        return self::isNewNetwork($accountId, $ip, now()) && self::isSuspicious($accountId);
    }

    private static function isSuspicious(int $accountId): bool
    {
        return FraudAlert::where('account_id', $accountId)->where('status', 'open')->whereIn('rule', FraudAlert::LOGIN_RULES)->exists()
            || AccountEvent::whereIn('type', AccountEvent::FAILED)->where('account_id', $accountId)
                ->where('created_at', '>=', now()->subDay())->count() >= self::SUSPICIOUS_FAILURES;
    }

    // ------------------------------------------------------------ apoio

    /**
     * A conta já entrava por outra rede, e nesta não tinha entrado até poucas horas antes (ot.fraud.new_network_hours).
     */
    private static function isNewNetwork(int $accountId, ?string $ip, Carbon $at): bool
    {
        if (! $ip) {
            return false;
        }
        $known = AccountEvent::successful()->where('account_id', $accountId)->whereNotNull('ip')
            ->where('created_at', '<', $at->copy()->subHours(self::hours()))->distinct()->pluck('ip')->map(self::network(...));

        return $known->isNotEmpty() && ! $known->contains(self::network($ip));
    }

    /** Rede do IP: 203.0.x.x no IPv4; os dois primeiros blocos no IPv6. */
    public static function network(string $ip): string
    {
        $bytes = (string) @inet_pton($ip);

        return match (strlen($bytes)) {
            4 => implode('.', array_slice(explode('.', $ip), 0, 2)).'.x.x',
            16 => implode(':', str_split(bin2hex(substr($bytes, 0, 4)), 4)).'::/32',
            default => $ip,
        };
    }

    /** Nome do país em português, ou o próprio código se o PHP não tiver a extensão intl. */
    public static function countryName(string $code): string
    {
        return match (true) {
            $code === 'T1' => 'rede Tor',
            class_exists(Locale::class) => Locale::getDisplayRegion("-{$code}", 'pt_BR') ?: $code,
            default => $code,
        };
    }

    /** @return array<string, string> de onde veio o acesso, para os detalhes do alerta */
    private static function origin(AccountEvent $event): array
    {
        return array_filter(['IP' => $event->ip, 'País' => $event->country ? self::countryName($event->country) : null]);
    }

    /**
     * @param  list<string>  $types
     * @param  Collection<int, int>|null  $accounts
     * @return Collection<int, AccountEvent>
     */
    private static function recent(array $types, ?Collection $accounts = null): Collection
    {
        return AccountEvent::whereIn('type', $types)->whereNotNull('ip')->where('created_at', '>=', now()->subDays(self::LOOKBACK_DAYS))
            ->when($accounts, fn ($q) => $q->whereIn('account_id', $accounts))->oldest('id')->get();
    }

    /** @param  array<string, string|int>  $details */
    private static function raise(string $rule, string $key, ?int $accountId, string $severity, string $title, array $details): int
    {
        return (int) (bool) FraudAlert::raise($rule, $key, $accountId, $severity, $title, $details);
    }

    private static function hours(): int
    {
        return max(1, (int) config('ot.fraud.new_network_hours'));
    }
}
