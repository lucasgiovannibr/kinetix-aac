<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Guerras de guilda (guild_wars / guildwar_kills do Canary). Regras em docs/guildas.md, seção 3.7.
 *
 * O site cria o convite e responde a ele; quem encerra é o jogo (limite de frags no death.lua,
 * fim do tempo no globalevent UpdateGuildWarStatus). A rendição é feita pelo site.
 */
class GuildWars
{
    public const INVITE = 0;

    public const ACTIVE = 1;

    public const DECLINED = 2;

    public const CANCELLED = 3;

    public const ENDED = 4;

    public const FRAGS_MIN = 10;

    public const FRAGS_MAX = 1000;

    public const DAYS_MIN = 7;

    public const DAYS_MAX = 180;

    /** Horas até um convite sem resposta expirar (o servidor apaga os vencidos ao iniciar). */
    public const INVITE_HOURS = 72;

    /**
     * Guerras com kills de cada lado, datas, vencedor e expiração do convite.
     *
     * @param  callable(Builder): Builder  $filter
     */
    public static function list(callable $filter): Collection
    {
        $db = Guilds::db();
        $rows = $filter($db->table('guild_wars'))->orderByDesc('started')->orderByDesc('id')->get();
        $counts = $db->table('guildwar_kills')->whereIn('warid', $rows->pluck('id'))
            ->selectRaw('warid, killerguild, count(*) as total')->groupBy('warid', 'killerguild')->get()
            ->groupBy('warid');

        return $rows->map(function ($w) use ($counts) {
            $byGuild = ($counts[$w->id] ?? collect())->pluck('total', 'killerguild');
            $w->status = (int) $w->status;
            $w->guild1 = (int) $w->guild1;
            $w->guild2 = (int) $w->guild2;
            $w->kills1 = (int) ($byGuild[$w->guild1] ?? 0);
            $w->kills2 = (int) ($byGuild[$w->guild2] ?? 0);
            $w->start = Carbon::createFromTimestamp($w->started)->setTimezone(config('app.timezone'))->locale('pt_BR');
            $w->end = $w->ended ? Carbon::createFromTimestamp($w->ended)->setTimezone(config('app.timezone'))->locale('pt_BR') : null;
            $w->expires = $w->status === self::INVITE ? $w->start->copy()->addHours(self::INVITE_HOURS) : null;
            $w->expired = $w->expires?->isPast() ?? false;
            $w->surrendered = null;
            $w->winner = null;
            $w->byLimit = false;
            if ($w->status === self::ENDED) {
                $surrender = (int) ($w->surrender_guild ?? 0);
                if ($surrender) {
                    $w->surrendered = $surrender === $w->guild1 ? $w->name1 : $w->name2;
                    $w->winner = $surrender === $w->guild1 ? $w->name2 : $w->name1;
                } else {
                    $w->byLimit = $w->frags_limit > 0 && max($w->kills1, $w->kills2) >= $w->frags_limit;
                    $w->winner = $w->kills1 === $w->kills2 ? null : ($w->kills1 > $w->kills2 ? $w->name1 : $w->name2);
                }
            }

            return $w;
        });
    }

    public static function find(int $warId): ?object
    {
        return static::list(fn ($q) => $q->where('id', $warId))->first();
    }

    /** Já existe guerra ativa (ou, se não for $activeOnly, também um convite ainda válido) entre as duas guildas? */
    public static function hasOpenWar(int $guildA, int $guildB, bool $activeOnly = false): bool
    {
        return Guilds::db()->table('guild_wars')
            ->where(fn ($q) => $q->where(fn ($q) => $q->where('guild1', $guildA)->where('guild2', $guildB))
                ->orWhere(fn ($q) => $q->where('guild1', $guildB)->where('guild2', $guildA)))
            ->where(fn ($q) => $q->where('status', self::ACTIVE)
                ->when(! $activeOnly, fn ($q) => $q->orWhere(fn ($q) => $q->where('status', self::INVITE)->where('started', '>', now()->subHours(self::INVITE_HOURS)->timestamp))))
            ->exists();
    }

    /** A guilda tem guerra ativa ou convite de guerra ainda válido (enviado ou recebido)? */
    public static function hasOpenWarsFor(int $guildId): bool
    {
        return Guilds::db()->table('guild_wars')
            ->where(fn ($q) => $q->where('guild1', $guildId)->orWhere('guild2', $guildId))
            ->where(fn ($q) => $q->where('status', self::ACTIVE)
                ->orWhere(fn ($q) => $q->where('status', self::INVITE)->where('started', '>', now()->subHours(self::INVITE_HOURS)->timestamp)))
            ->exists();
    }

    public static function declare(object $guild, object $enemy, int $frags, int $days): int
    {
        return Guilds::db()->table('guild_wars')->insertGetId([
            'guild1' => $guild->id, 'guild2' => $enemy->id, 'name1' => $guild->name, 'name2' => $enemy->name,
            'status' => self::INVITE, 'started' => now()->timestamp, 'ended' => 0,
            'frags_limit' => $frags, 'payment' => 0, 'duration_days' => $days,
        ]);
    }

    /** Muda o status só se a guerra ainda estiver no status esperado (evita corrida entre duas respostas). */
    public static function transition(int $warId, int $from, array $changes): bool
    {
        return Guilds::db()->table('guild_wars')->where('id', $warId)->where('status', $from)->update($changes) === 1;
    }
}
