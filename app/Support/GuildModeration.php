<?php

namespace App\Support;

use App\Models\GuildEvent;
use App\Models\GuildProfile;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;

/**
 * Guildas para a moderação do painel: lista com líder e membros, perfis alterados recentemente (para revisar
 * descrição e logo) e o detalhe de uma guilda.
 */
class GuildModeration
{
    /** Perfis alterados nestes dias entram na fila "Para revisar". */
    public const REVIEW_DAYS = 14;

    /** Mudanças no perfil que a equipe revisa. */
    public const PROFILE_EVENTS = ['profile', 'logo', 'created'];

    public const SORTS = ['name' => 'guilds.name', 'members' => 'members', 'created' => 'guilds.creationdata'];

    /**
     * @param  array{search: string, sort: string, dir: string, locked: bool}  $f
     */
    public static function paginate(array $f): LengthAwarePaginator
    {
        $locked = $f['locked'] ? GuildProfile::whereNotNull('locked_at')->pluck('guild_id')->all() : null;
        $guilds = self::base()
            ->when($f['search'] !== '', function (Builder $q) use ($f) {
                $like = '%'.addcslashes($f['search'], '%_\\').'%';
                $q->where(fn (Builder $w) => $w->where('guilds.name', 'like', $like)->orWhere('leader.name', 'like', $like));
            })
            ->when($locked !== null, fn (Builder $q) => $q->whereIn('guilds.id', $locked ?: [0]))
            ->orderBy(self::SORTS[$f['sort']] ?? 'guilds.name', $f['dir'] === 'desc' ? 'desc' : 'asc')->orderBy('guilds.id')
            ->paginate(30)->withQueryString();

        self::attachProfiles($guilds->getCollection());

        return $guilds;
    }

    /**
     * Guildas com perfil novo ou alterado nos últimos dias, da mudança mais recente para a mais antiga.
     *
     * @return Collection<int, object>
     */
    public static function recentChanges(int $limit = 12): Collection
    {
        $latest = GuildEvent::whereIn('type', self::PROFILE_EVENTS)->where('created_at', '>=', now()->subDays(self::REVIEW_DAYS))
            ->selectRaw('guild_id, MAX(created_at) as changed_at')->groupBy('guild_id')
            ->orderByDesc('changed_at')->limit($limit)->pluck('changed_at', 'guild_id');
        if ($latest->isEmpty()) {
            return collect();
        }

        $guilds = self::base()->whereIn('guilds.id', $latest->keys())->get();
        self::attachProfiles($guilds);

        return $guilds->each(fn (object $g) => $g->changed_at = $latest[$g->id])
            ->filter(fn (object $g) => $g->logo || $g->description || trim((string) $g->motd) !== '')
            ->sortByDesc('changed_at')->values();
    }

    /** Uma guilda com líder, total de membros e perfil do site. */
    public static function find(int $id): ?object
    {
        $guild = self::base()->where('guilds.id', $id)->first();
        if ($guild) {
            self::attachProfiles(collect([$guild]));
        }

        return $guild;
    }

    /** Guilda com o nome do líder e o total de membros. */
    private static function base(): Builder
    {
        return Guilds::db()->table('guilds')
            ->leftJoin('players as leader', 'leader.id', '=', 'guilds.ownerid')
            ->select(['guilds.*', 'leader.name as leader_name', 'leader.account_id as leader_account'])
            ->selectSub(fn ($q) => $q->from('guild_membership')->whereColumn('guild_membership.guild_id', 'guilds.id')->selectRaw('count(*)'), 'members');
    }

    /** Junta descrição, logo, trava do perfil do site e o que a guilda preencheu (profile_parts) a cada guilda. */
    private static function attachProfiles(Collection $guilds): void
    {
        $profiles = GuildProfile::whereIn('guild_id', $guilds->pluck('id'))->get()->keyBy('guild_id');
        $guilds->each(function (object $g) use ($profiles) {
            $profile = $profiles[$g->id] ?? null;
            $g->description = $profile?->description;
            $g->logo = $profile?->logoUrl($g->name);
            $g->locked_at = $profile?->locked_at;
            $g->locked_reason = $profile?->locked_reason;
            $g->members = (int) $g->members;
            $g->profile_parts = array_keys(array_filter(['Logo' => $g->logo, 'Descrição' => $g->description, 'Mensagem' => trim((string) $g->motd)]));
        });
    }
}
