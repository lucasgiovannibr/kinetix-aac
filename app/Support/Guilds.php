<?php

namespace App\Support;

use App\Models\Canary\PlayerOnline;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Consultas e regras de guilda sobre as tabelas do Canary. */
class Guilds
{
    public const NAME_MIN = 3;

    public const NAME_MAX = 29;

    public static function db()
    {
        return DB::connection('canary');
    }

    public static function findByName(string $name): ?object
    {
        return static::db()->table('guilds')->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first();
    }

    /** Membros com rank, ordenados do maior rank para o menor. */
    public static function members(int $guildId): Collection
    {
        $rows = static::db()->table('guild_membership')
            ->join('players', 'players.id', '=', 'guild_membership.player_id')
            ->join('guild_ranks', 'guild_ranks.id', '=', 'guild_membership.rank_id')
            ->where('guild_membership.guild_id', $guildId)
            ->where('players.deletion', 0)
            ->orderByDesc('guild_ranks.level')->orderBy('guild_ranks.id')->orderBy('players.name')
            ->get(['players.id', 'players.name', 'players.level', 'players.vocation', 'players.account_id',
                'guild_ranks.name as rank', 'guild_ranks.level as rank_level', 'guild_membership.nick']);
        $online = PlayerOnline::whereIn('player_id', $rows->pluck('id'))->pluck('player_id')->all();

        return $rows->each(function ($m) use ($online) {
            $m->online = in_array($m->id, $online, true);
            $m->vocation_name = config('ot.vocations')[$m->vocation] ?? 'Desconhecida';
        });
    }

    /** Maior nível de rank que algum personagem da conta tem na guilda (0 = nenhum). */
    public static function accountRankLevel(int $guildId, int $accountId): int
    {
        return (int) static::db()->table('guild_membership')
            ->join('players', 'players.id', '=', 'guild_membership.player_id')
            ->join('guild_ranks', 'guild_ranks.id', '=', 'guild_membership.rank_id')
            ->where('guild_membership.guild_id', $guildId)->where('players.account_id', $accountId)
            ->max('guild_ranks.level');
    }

    /** Personagens da conta que podem fundar ou entrar numa guilda: vivos e sem guilda. */
    public static function freeCharacters(int $accountId): Collection
    {
        return static::db()->table('players')
            ->leftJoin('guild_membership', 'guild_membership.player_id', '=', 'players.id')
            ->where('players.account_id', $accountId)->where('players.deletion', 0)
            ->whereNull('guild_membership.player_id')
            ->orderByDesc('players.level')->get(['players.id', 'players.name', 'players.level']);
    }

    public static function isOnline(int $playerId): bool
    {
        return PlayerOnline::where('player_id', $playerId)->exists();
    }

    /** Mensagem de erro do nome da guilda, ou null se for válido. */
    public static function nameError(string $name): ?string
    {
        $len = mb_strlen($name);
        if ($len < self::NAME_MIN || $len > self::NAME_MAX) {
            return 'O nome deve ter de '.self::NAME_MIN.' a '.self::NAME_MAX.' caracteres.';
        }
        if (! preg_match('/^[A-Za-z][A-Za-z0-9 ]*$/', $name) || str_contains($name, '  ') || str_ends_with($name, ' ')) {
            return 'O nome deve começar com uma letra e ter só letras, números e espaços simples.';
        }
        if (in_array(strtolower($name), ['create'], true) || static::findByName($name)) {
            return 'Já existe uma guilda com este nome.';
        }

        return null;
    }

    /** Cria a guilda com os 3 ranks padrão (o trigger do Canary faz isso no MySQL) e o líder como membro. */
    public static function create(string $name, int $leaderId): int
    {
        return static::db()->transaction(function () use ($name, $leaderId) {
            $db = static::db();
            $id = (int) $db->table('guilds')->insertGetId(['name' => $name, 'ownerid' => $leaderId, 'creationdata' => time(), 'motd' => '']);
            if (! $db->table('guild_ranks')->where('guild_id', $id)->exists()) {
                $db->table('guild_ranks')->insert([
                    ['guild_id' => $id, 'name' => 'The Leader', 'level' => 3],
                    ['guild_id' => $id, 'name' => 'Vice-Leader', 'level' => 2],
                    ['guild_id' => $id, 'name' => 'Member', 'level' => 1],
                ]);
            }
            $rank = $db->table('guild_ranks')->where('guild_id', $id)->orderByDesc('level')->value('id');
            $db->table('guild_membership')->insert(['player_id' => $leaderId, 'guild_id' => $id, 'rank_id' => $rank, 'nick' => '']);

            return $id;
        });
    }

    /** Adiciona o personagem no menor rank da guilda. */
    public static function addMember(int $guildId, int $playerId): void
    {
        $rank = static::db()->table('guild_ranks')->where('guild_id', $guildId)->orderBy('level')->value('id');
        static::db()->table('guild_membership')->insert(['player_id' => $playerId, 'guild_id' => $guildId, 'rank_id' => $rank, 'nick' => '']);
    }
}
