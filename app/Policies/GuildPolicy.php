<?php

namespace App\Policies;

use App\Models\Canary\Account;
use App\Models\GuildProfile;
use App\Support\Guilds;

/**
 * Quem pode fazer o quê numa guilda (docs/guildas.md, seção 4).
 *
 * A guilda é a linha de `guilds` do Canary (objeto do query builder), por isso as habilidades
 * são registradas com Gate::define no AppServiceProvider: `Gate::allows('guild.invite', $guild)`.
 * O nível vale para a conta: o maior rank entre os personagens dela na guilda (3 líder, 2 vice, 1 membro).
 */
class GuildPolicy
{
    public const LEADER = 3;

    public const VICE = 2;

    public const MEMBER = 1;

    /** Habilidade do Gate => método desta classe. */
    public const ABILITIES = [
        'guild.applications' => 'manageApplications',
        'guild.invite' => 'invite',
        'guild.profile' => 'editProfile',
        'guild.members' => 'manageMembers',
        'guild.member' => 'manageMember',
        'guild.assign-rank' => 'assignRank',
        'guild.ranks' => 'manageRanks',
        'guild.wars' => 'manageWars',
        'guild.leadership' => 'manageLeadership',
        'guild.events' => 'viewEvents',
    ];

    /** Aceitar/recusar candidaturas e abrir/fechar a guilda para candidaturas. */
    public function manageApplications(Account $account, object $guild): bool
    {
        return $this->level($account, $guild) >= self::VICE;
    }

    /** Convidar personagens e cancelar convites. */
    public function invite(Account $account, object $guild): bool
    {
        return $this->level($account, $guild) >= self::VICE;
    }

    /** Descrição, MOTD e logo (não com o perfil travado pela equipe). */
    public function editProfile(Account $account, object $guild): bool
    {
        return $this->level($account, $guild) >= self::VICE && ! GuildProfile::isLocked((int) $guild->id);
    }

    /** Abrir o painel de membros (a ação em cada membro passa por manageMember). */
    public function manageMembers(Account $account, object $guild): bool
    {
        return $this->level($account, $guild) >= self::VICE;
    }

    /** Mudar rank, título ou expulsar um membro com o nível de rank informado: líder mexe em todos menos líder; vice só em membros. */
    public function manageMember(Account $account, object $guild, int $targetRankLevel): bool
    {
        return self::levelCanManage($this->level($account, $guild), $targetRankLevel);
    }

    /** Pôr um membro (nível atual informado) num rank de outro nível: líder usa ranks vice e membro; vice só ranks de membro. */
    public function assignRank(Account $account, object $guild, int $targetRankLevel, int $newRankLevel): bool
    {
        return self::levelCanAssign($this->level($account, $guild), $targetRankLevel, $newRankLevel);
    }

    /** Regra de manageMember a partir do nível de quem age (para telas que checam muitos membros sem consultar o banco a cada um). */
    public static function levelCanManage(int $actorLevel, int $targetRankLevel): bool
    {
        return match ($actorLevel) {
            self::LEADER => $targetRankLevel < self::LEADER,
            self::VICE => $targetRankLevel === self::MEMBER,
            default => false,
        };
    }

    /** Regra de assignRank a partir do nível de quem age. */
    public static function levelCanAssign(int $actorLevel, int $targetRankLevel, int $newRankLevel): bool
    {
        if (! self::levelCanManage($actorLevel, $targetRankLevel) || $newRankLevel >= self::LEADER) {
            return false;
        }

        return $actorLevel === self::LEADER || $newRankLevel === self::MEMBER;
    }

    /** Renomear, criar e apagar ranks. */
    public function manageRanks(Account $account, object $guild): bool
    {
        return $this->level($account, $guild) >= self::LEADER;
    }

    /** Declarar, aceitar, recusar, cancelar guerra e render-se. */
    public function manageWars(Account $account, object $guild): bool
    {
        return $this->level($account, $guild) >= self::LEADER;
    }

    /** Passar a liderança e dissolver a guilda. */
    public function manageLeadership(Account $account, object $guild): bool
    {
        return $this->level($account, $guild) >= self::LEADER;
    }

    /** Ver o registro de eventos: qualquer membro. */
    public function viewEvents(Account $account, object $guild): bool
    {
        return $this->level($account, $guild) >= self::MEMBER;
    }

    private function level(Account $account, object $guild): int
    {
        return Guilds::accountRankLevel((int) $guild->id, (int) $account->id);
    }
}
