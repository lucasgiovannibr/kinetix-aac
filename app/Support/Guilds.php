<?php

namespace App\Support;

use App\Models\Canary\PlayerOnline;
use App\Models\CharacterDeletion;
use App\Models\ForbiddenName;
use App\Models\GuildApplication;
use App\Models\GuildEvent;
use App\Models\GuildMemberJoin;
use App\Models\GuildProfile;
use App\Policies\GuildPolicy;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Consultas e regras de guilda sobre as tabelas do Canary. */
class Guilds
{
    public const NAME_MIN = 3;

    public const NAME_MAX = 29;

    /** Ranks por guilda: os 3 originais + extras. */
    public const MAX_RANKS = 10;

    public const RANK_NAME_MAX = 30;

    /** Título do membro: limite da coluna `guild_membership.nick`. */
    public const NICK_MAX = 15;

    /** Limite da coluna `guilds.motd`. */
    public const MOTD_MAX = 255;

    public const DESCRIPTION_MAX = 1000;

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
                'guild_membership.rank_id', 'guild_ranks.name as rank', 'guild_ranks.level as rank_level', 'guild_membership.nick']);
        $online = PlayerOnline::whereIn('player_id', $rows->pluck('id'))->pluck('player_id')->all();
        $joins = GuildMemberJoin::where('guild_id', $guildId)->whereIn('player_id', $rows->pluck('id'))->pluck('joined_at', 'player_id');

        return $rows->each(function ($m) use ($online, $joins) {
            $m->joined_at = $joins[$m->id] ?? null;
            $m->rank_id = (int) $m->rank_id;
            $m->rank_level = (int) $m->rank_level;
            $m->online = in_array($m->id, $online, true);
            $m->vocation_name = config('ot.vocations')[$m->vocation] ?? 'Desconhecida';
        });
    }

    /**
     * Ranks da guilda do maior nível para o menor, com o total de membros.
     * Original = o rank de menor id de cada nível (criado junto com a guilda); só os extras podem ser apagados.
     *
     * @return Collection<int, object{id: int, name: string, level: int, members: int, original: bool}>
     */
    public static function ranks(int $guildId): Collection
    {
        $ranks = static::db()->table('guild_ranks')->where('guild_id', $guildId)
            ->orderByDesc('level')->orderBy('id')
            ->select('id', 'name', 'level')
            ->selectSub(fn ($q) => $q->from('guild_membership')->whereColumn('guild_membership.rank_id', 'guild_ranks.id')->selectRaw('count(*)'), 'members')
            ->get();
        $originals = $ranks->groupBy('level')->map(fn ($group) => $group->min('id'));

        return $ranks->each(function ($rank) use ($originals) {
            $rank->id = (int) $rank->id;
            $rank->level = (int) $rank->level;
            $rank->members = (int) $rank->members;
            $rank->original = (int) $originals[$rank->level] === (int) $rank->id;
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

    /** Nome do personagem de maior rank da conta na guilda (quem aparece como autor no registro), ou null. */
    public static function actorName(int $guildId, int $accountId): ?string
    {
        return static::db()->table('guild_membership')
            ->join('players', 'players.id', '=', 'guild_membership.player_id')
            ->join('guild_ranks', 'guild_ranks.id', '=', 'guild_membership.rank_id')
            ->where('guild_membership.guild_id', $guildId)->where('players.account_id', $accountId)
            ->orderByDesc('guild_ranks.level')->value('players.name');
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

    /**
     * Nome da guilda que algum destes personagens lidera, ou null.
     * `guilds.ownerid` apaga a guilda em cascata quando o personagem é excluído, então o líder não pode ser excluído.
     *
     * @param  iterable<int>  $playerIds
     */
    public static function ledBy(iterable $playerIds): ?string
    {
        return static::db()->table('guilds')->whereIn('ownerid', collect($playerIds)->all())->value('name');
    }

    /**
     * Personagens da conta que podem se candidatar agora: sem guilda, sem exclusão agendada
     * e sem outra candidatura pendente (cada personagem tem no máximo uma, em qualquer guilda).
     */
    public static function applicableCharacters(int $accountId): Collection
    {
        $characters = static::freeCharacters($accountId);
        $blocked = GuildApplication::whereIn('player_id', $characters->pluck('id'))->where('status', 'pending')->pluck('player_id')
            ->merge(CharacterDeletion::whereIn('player_id', $characters->pluck('id'))->pluck('player_id'))
            ->map(fn ($id) => (int) $id)->all();

        return $characters->reject(fn ($c) => in_array((int) $c->id, $blocked, true))->values();
    }

    /** A guilda aceita candidaturas novas? (padrão: sim, enquanto a liderança não fechar) */
    public static function acceptsApplications(int $guildId): bool
    {
        return (bool) (GuildProfile::where('guild_id', $guildId)->value('applications_open') ?? true);
    }

    /** Id do rank original (menor id) do nível informado. */
    public static function rankIdForLevel(int $guildId, int $level): ?int
    {
        $id = static::db()->table('guild_ranks')->where('guild_id', $guildId)->where('level', $level)->min('id');

        return $id === null ? null : (int) $id;
    }

    /** Passa a liderança: novo líder no rank de líder e em `ownerid`; o antigo vai para o rank de vice. */
    public static function transferLeadership(object $guild, int $newLeaderId): void
    {
        $leaderRank = static::rankIdForLevel($guild->id, GuildPolicy::LEADER);
        $viceRank = static::rankIdForLevel($guild->id, GuildPolicy::VICE);

        static::db()->transaction(function () use ($guild, $newLeaderId, $leaderRank, $viceRank) {
            $memberships = static::db()->table('guild_membership')->where('guild_id', $guild->id);
            (clone $memberships)->where('player_id', $guild->ownerid)->update(['rank_id' => $viceRank]);
            (clone $memberships)->where('player_id', $newLeaderId)->update(['rank_id' => $leaderRank]);
            static::db()->table('guilds')->where('id', $guild->id)->update(['ownerid' => $newLeaderId]);
        });
    }

    /**
     * Apaga a guilda: membros, ranks e convites no jogo; perfil, logo, datas de entrada e candidaturas pendentes no site.
     * O histórico de guerras fica (a guerra guarda os nomes das guildas).
     */
    public static function dissolve(object $guild): void
    {
        static::db()->transaction(function () use ($guild) {
            foreach (['guild_invites', 'guild_membership', 'guild_ranks'] as $table) {
                static::db()->table($table)->where('guild_id', $guild->id)->delete();
            }
            static::db()->table('guilds')->where('id', $guild->id)->delete();
        });

        GuildLogo::delete($guild->id);
        GuildProfile::where('guild_id', $guild->id)->delete();
        GuildMemberJoin::where('guild_id', $guild->id)->delete();
        GuildEvent::where('guild_id', $guild->id)->delete();
        GuildApplication::where('guild_id', $guild->id)->where('status', 'pending')->update(['status' => 'rejected']);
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
        if (ForbiddenName::firstMatch($name) !== null) {
            return 'Este nome não é permitido. Escolha outro.';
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
            static::recordJoin($id, $leaderId);

            return $id;
        });
    }

    /** Adiciona o personagem no rank nível 1 original da guilda (o de menor id). */
    public static function addMember(int $guildId, int $playerId): void
    {
        $rank = static::db()->table('guild_ranks')->where('guild_id', $guildId)->orderBy('level')->orderBy('id')->value('id');
        static::db()->table('guild_membership')->insert(['player_id' => $playerId, 'guild_id' => $guildId, 'rank_id' => $rank, 'nick' => '']);
    }

    /**
     * Por que o personagem não pode entrar numa guilda agora, ou null se pode.
     * Entrar exige o personagem fora do jogo: o Canary só lê a guilda no login.
     */
    public static function joinError(object $player): ?string
    {
        if ((int) $player->deletion !== 0 || CharacterDeletion::where('player_id', $player->id)->exists()) {
            return "{$player->name} está agendado para exclusão.";
        }
        if (static::db()->table('guild_membership')->where('player_id', $player->id)->exists()) {
            return "{$player->name} já está em uma guilda.";
        }
        if (static::isOnline($player->id)) {
            return "{$player->name} está online. Saia do jogo com ele e tente de novo.";
        }

        return null;
    }

    /** Coloca o personagem na guilda e encerra o que ele tinha pendente (convites e candidaturas). */
    public static function join(int $guildId, int $playerId): void
    {
        static::addMember($guildId, $playerId);
        static::recordJoin($guildId, $playerId);
        static::clearPending($playerId);
    }

    /** Guarda a data de entrada (mostrada na lista de membros). */
    public static function recordJoin(int $guildId, int $playerId): void
    {
        GuildMemberJoin::updateOrCreate(['player_id' => $playerId], ['guild_id' => $guildId, 'joined_at' => now()]);
    }

    /** Apaga os convites e retira as candidaturas pendentes do personagem (ele entrou ou fundou uma guilda). */
    public static function clearPending(int $playerId): void
    {
        static::db()->table('guild_invites')->where('player_id', $playerId)->delete();
        GuildApplication::where('player_id', $playerId)->where('status', 'pending')->update(['status' => 'withdrawn']);
    }

    /**
     * Convites pendentes da guilda, do mais antigo para o mais novo.
     *
     * @return Collection<int, object{id: int, name: string, level: int, account_id: int, invited_at: Carbon}>
     */
    public static function invites(int $guildId): Collection
    {
        return static::db()->table('guild_invites')
            ->join('players', 'players.id', '=', 'guild_invites.player_id')
            ->where('guild_invites.guild_id', $guildId)->where('players.deletion', 0)
            ->orderBy('guild_invites.date')->orderBy('players.name')
            ->get(['players.id', 'players.name', 'players.level', 'players.account_id', 'guild_invites.date'])
            ->each(fn ($i) => $i->invited_at = Carbon::createFromTimestamp($i->date)->setTimezone(config('app.timezone')));
    }

    /**
     * Convites recebidos pelos personagens da conta.
     *
     * @return Collection<int, object{player_id: int, player_name: string, guild_name: string, invited_at: Carbon}>
     */
    public static function invitesForAccount(int $accountId): Collection
    {
        return static::db()->table('guild_invites')
            ->join('players', 'players.id', '=', 'guild_invites.player_id')
            ->join('guilds', 'guilds.id', '=', 'guild_invites.guild_id')
            ->where('players.account_id', $accountId)->where('players.deletion', 0)
            ->orderByDesc('guild_invites.date')
            ->get(['players.id as player_id', 'players.name as player_name', 'guilds.name as guild_name', 'guild_invites.date'])
            ->each(fn ($i) => $i->invited_at = Carbon::createFromTimestamp($i->date)->setTimezone(config('app.timezone')));
    }
}
