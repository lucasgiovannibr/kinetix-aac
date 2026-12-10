<?php

namespace App\Support;

use App\Models\Canary\Account;
use App\Models\StaffAuditLog;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Banimentos e bloqueios de nome gravados nas tabelas do Canary (`account_bans`, `ip_bans`, `player_namelocks`),
 * do mesmo jeito que os comandos /ban, /ipban e /namelock do jogo. Tudo vai para o log de auditoria.
 *
 * O Canary exige que `banned_by` seja um personagem: usa o primeiro personagem da conta da equipe e, se ela não
 * tiver nenhum, o primeiro da conta punida. Quem já está dentro do jogo continua até sair (o site não derruba
 * jogador online); o bloqueio vale a partir do próximo login.
 */
class Punishments
{
    /** Motivos padrão (chave => texto que o jogador vê ao tentar entrar). */
    public const REASONS = [
        'bot' => 'Uso de bot ou programa não autorizado',
        'bug' => 'Abuso de bug',
        'rmt' => 'Comércio com dinheiro real',
        'offensive' => 'Linguagem ofensiva',
        'harassment' => 'Ameaça ou assédio',
        'spam' => 'Spam ou propaganda',
        'name' => 'Nome impróprio',
        'impersonation' => 'Se passar pela equipe',
        'fraud' => 'Fraude de pagamento',
        'multiclient' => 'Uso proibido de várias contas',
        'other' => 'Outro motivo',
    ];

    /** Tipo de violação das denúncias (ticket `details.violation`) => motivo padrão do banimento. */
    private const VIOLATION_REASONS = [
        'name' => 'name', 'statement' => 'offensive', 'bug_abuse' => 'bug', 'bot' => 'bot', 'staff' => 'impersonation',
    ];

    /** Duração em dias => rótulo. 0 = permanente. */
    public const DURATIONS = [1 => '1 dia', 3 => '3 dias', 7 => '7 dias', 15 => '15 dias', 30 => '30 dias', 90 => '90 dias', 0 => 'Permanente'];

    /** Duração sugerida pelo número de banimentos anteriores da conta: 1º, 2º, 3º, 4º em diante. */
    public const ESCALATION = [3, 7, 30, 0];

    /** Sugestão de duração para o próximo banimento, pela reincidência. */
    public static function suggestedDays(int $previousBans): int
    {
        return self::ESCALATION[min($previousBans, count(self::ESCALATION) - 1)];
    }

    /** Motivo padrão que combina com a violação denunciada, ou null. */
    public static function reasonForViolation(?string $violation): ?string
    {
        return self::VIOLATION_REASONS[$violation] ?? null;
    }

    /** Texto gravado no Canary: motivo padrão + detalhe da equipe. */
    public static function reasonText(string $reason, ?string $details): string
    {
        return mb_substr(trim((self::REASONS[$reason] ?? $reason).($details ? ': '.$details : '')), 0, 255);
    }

    /**
     * Bane a conta. Com `$withIp`, bane também os IPs do último login de cada personagem pelo mesmo prazo.
     *
     * @return string|null erro para mostrar, ou null quando deu certo
     */
    public static function banAccount(Account $account, string $reason, int $days, Account $staff, bool $withIp = false): ?string
    {
        $db = DB::connection('canary');
        if (self::activeBan($account->id)) {
            return 'Esta conta já está banida. Retire o banimento atual antes de aplicar outro.';
        }
        if (! $bannedBy = self::bannerId($staff, $account->id)) {
            return 'Não foi possível registrar o banimento: nem a sua conta nem a conta punida têm personagem.';
        }

        $now = time();
        $db->transaction(function () use ($db, $account, $reason, $days, $bannedBy, $now) {
            $db->table('account_bans')->where('account_id', $account->id)->delete();
            $db->table('account_bans')->insert([
                'account_id' => $account->id, 'reason' => $reason, 'banned_at' => $now,
                'expires_at' => $days > 0 ? $now + $days * 86400 : 0, 'banned_by' => $bannedBy,
            ]);
            $db->table('account_sessions')->where('account_id', $account->id)->delete();
        });

        $ips = [];
        if ($withIp) {
            foreach (self::accountIps($account->id) as $ip) {
                if (! self::activeIpBan($ip)) {
                    self::insertIpBan($ip, $reason, $days, $bannedBy);
                    $ips[] = AccountLookup::ip($ip);
                }
            }
        }

        StaffAuditLog::record('players.ban', ['type' => 'account', 'id' => $account->id, 'label' => $account->name], $reason,
            array_filter(['duration' => self::DURATIONS[$days] ?? "{$days} dias", 'ips' => $ips ? implode(', ', $ips) : null]), Worlds::default(), $staff);

        return null;
    }

    /** Retira o banimento em vigor e guarda no histórico com o fim de agora (o /unban do jogo só apaga). */
    public static function unbanAccount(Account $account, string $note, Account $staff): bool
    {
        $db = DB::connection('canary');
        $ban = $db->table('account_bans')->where('account_id', $account->id)->first();
        if (! $ban) {
            return false;
        }

        $db->transaction(function () use ($db, $ban) {
            $db->table('account_ban_history')->insert([
                'account_id' => $ban->account_id, 'reason' => $ban->reason, 'banned_at' => $ban->banned_at,
                'expired_at' => time(), 'banned_by' => $ban->banned_by,
            ]);
            $db->table('account_bans')->where('account_id', $ban->account_id)->delete();
        });

        StaffAuditLog::record('players.unban', ['type' => 'account', 'id' => $account->id, 'label' => $account->name], $note,
            ['reason' => $ban->reason], Worlds::default(), $staff);

        return true;
    }

    /** @return string|null erro para mostrar, ou null quando deu certo */
    public static function banIp(string $ip, string $reason, int $days, Account $staff): ?string
    {
        $value = AccountLookup::ipValue($ip);
        if (self::activeIpBan($value)) {
            return "O IP {$ip} já está banido.";
        }
        if (! $bannedBy = self::bannerId($staff, null)) {
            return 'Não foi possível registrar o banimento: sua conta precisa ter um personagem.';
        }

        self::insertIpBan($value, $reason, $days, $bannedBy);
        StaffAuditLog::record('players.ipban', ['type' => 'ip', 'id' => null, 'label' => $ip], $reason,
            ['duration' => self::DURATIONS[$days] ?? "{$days} dias"], Worlds::default(), $staff);

        return null;
    }

    public static function unbanIp(int $value, string $note, Account $staff): bool
    {
        $deleted = DB::connection('canary')->table('ip_bans')->where('ip', $value)->delete();
        if ($deleted) {
            StaffAuditLog::record('players.ipunban', ['type' => 'ip', 'id' => null, 'label' => AccountLookup::ip($value)], $note,
                [], Worlds::default(), $staff);
        }

        return (bool) $deleted;
    }

    /**
     * Bloqueia o nome do personagem: o Canary recusa o login dele até o nome ser trocado.
     *
     * @return string|null erro para mostrar, ou null quando deu certo
     */
    public static function namelock(object $player, string $reason, Account $staff): ?string
    {
        $db = DB::connection('canary');
        if ($db->table('player_namelocks')->where('player_id', $player->id)->exists()) {
            return "{$player->name} já está com o nome bloqueado.";
        }

        $db->table('player_namelocks')->insert([
            'player_id' => $player->id, 'reason' => $reason, 'namelocked_at' => time(),
            'namelocked_by' => self::bannerId($staff, null) ?? $player->id,
        ]);
        StaffAuditLog::record('players.namelock', ['type' => 'account', 'id' => $player->account_id, 'label' => $player->name], $reason,
            ['character' => $player->name], Worlds::default(), $staff);

        return null;
    }

    public static function removeNamelock(object $player, string $note, Account $staff): bool
    {
        $deleted = DB::connection('canary')->table('player_namelocks')->where('player_id', $player->id)->delete();
        if ($deleted) {
            StaffAuditLog::record('players.unnamelock', ['type' => 'account', 'id' => $player->account_id, 'label' => $player->name], $note,
                ['character' => $player->name], Worlds::default(), $staff);
        }

        return (bool) $deleted;
    }

    /** Banimento em vigor da conta (expires_at 0 = permanente), ou null. */
    public static function activeBan(int $accountId): ?object
    {
        return DB::connection('canary')->table('account_bans')->where('account_id', $accountId)
            ->where(fn ($q) => $q->where('expires_at', '<=', 0)->orWhere('expires_at', '>', time()))->first();
    }

    public static function activeIpBan(int $value): ?object
    {
        return DB::connection('canary')->table('ip_bans')->where('ip', $value)
            ->where(fn ($q) => $q->where('expires_at', '<=', 0)->orWhere('expires_at', '>', time()))->first();
    }

    /** Personagens da conta com o nome bloqueado (player_id => motivo). */
    public static function namelocks(int $accountId): Collection
    {
        return DB::connection('canary')->table('player_namelocks')
            ->join('players', 'players.id', '=', 'player_namelocks.player_id')
            ->where('players.account_id', $accountId)
            ->pluck('player_namelocks.reason', 'player_namelocks.player_id');
    }

    /** IPs (formato do Canary) do último login dos personagens da conta. */
    private static function accountIps(int $accountId): array
    {
        return DB::connection('canary')->table('players')->where('account_id', $accountId)->where('lastip', '>', 0)
            ->distinct()->pluck('lastip')->map(fn ($ip) => (int) $ip)->all();
    }

    private static function insertIpBan(int $value, string $reason, int $days, int $bannedBy): void
    {
        $now = time();
        $db = DB::connection('canary');
        $db->table('ip_bans')->where('ip', $value)->delete();
        $db->table('ip_bans')->insert([
            'ip' => $value, 'reason' => $reason, 'banned_at' => $now,
            'expires_at' => $days > 0 ? $now + $days * 86400 : 0, 'banned_by' => $bannedBy,
        ]);
    }

    /** Personagem gravado como autor da punição (exigência do Canary). */
    private static function bannerId(Account $staff, ?int $fallbackAccountId): ?int
    {
        $players = DB::connection('canary')->table('players');

        return ((clone $players)->where('account_id', $staff->id)->min('id')
            ?? ($fallbackAccountId ? (clone $players)->where('account_id', $fallbackAccountId)->min('id') : null)) ?: null;
    }
}
