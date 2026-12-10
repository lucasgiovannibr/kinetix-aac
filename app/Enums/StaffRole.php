<?php

namespace App\Enums;

/**
 * Cargo da equipe no site. É independente do `group_id` dos personagens no jogo: ter um GM no jogo não dá
 * acesso ao painel, e o cargo do site pode ser limitado a alguns mundos.
 */
enum StaffRole: string
{
    case Admin = 'admin';
    case CommunityManager = 'community_manager';
    case GameMaster = 'gamemaster';
    case Support = 'support';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrador',
            self::CommunityManager => 'Community Manager',
            self::GameMaster => 'Gamemaster',
            self::Support => 'Suporte',
        };
    }

    /** @return list<StaffPermission> */
    public function permissions(): array
    {
        return match ($this) {
            self::Admin => StaffPermission::cases(),
            self::CommunityManager => [
                StaffPermission::PlayersView, StaffPermission::TicketsReply, StaffPermission::PollsManage,
                StaffPermission::NewsManage, StaffPermission::AuditView, StaffPermission::PaymentsView,
                StaffPermission::BazaarView, StaffPermission::PartnersManage,
            ],
            self::GameMaster => [StaffPermission::PlayersView, StaffPermission::PlayersBan, StaffPermission::PlayersSupport, StaffPermission::TicketsReply],
            self::Support => [StaffPermission::PlayersView, StaffPermission::PlayersSupport, StaffPermission::TicketsReply],
        };
    }

    public function grants(StaffPermission $permission): bool
    {
        return in_array($permission, $this->permissions(), true);
    }
}
