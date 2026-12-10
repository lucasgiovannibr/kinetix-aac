<?php

namespace App\Enums;

/**
 * Permissões do painel da equipe. Cada uma vira um Gate com o mesmo nome (ex.: `@can('players.ban', $world)`).
 */
enum StaffPermission: string
{
    case PlayersView = 'players.view';
    case PlayersBan = 'players.ban';
    case PlayersSupport = 'players.support';
    case TicketsReply = 'tickets.reply';
    case PollsManage = 'polls.manage';
    case NewsManage = 'news.manage';
    case PaymentsView = 'payments.view';
    case CoinsManage = 'coins.manage';
    case CodesManage = 'codes.manage';
    case BazaarView = 'bazaar.view';
    case PartnersManage = 'partners.manage';
    case AuditView = 'audit.view';
    case StaffManage = 'staff.manage';

    public function label(): string
    {
        return match ($this) {
            self::PlayersView => 'Consultar contas e personagens',
            self::PlayersBan => 'Banir e desbanir',
            self::PlayersSupport => 'Ações de suporte na conta (sessões, 2FA, e-mail, personagens)',
            self::TicketsReply => 'Responder tickets',
            self::PollsManage => 'Criar e encerrar enquetes',
            self::NewsManage => 'Publicar notícias',
            self::PaymentsView => 'Ver pagamentos e extrato de coins',
            self::CoinsManage => 'Dar e tirar coins',
            self::CodesManage => 'Criar códigos de resgate',
            self::BazaarView => 'Consultar o Char Bazaar',
            self::PartnersManage => 'Avaliar parceiros da Twitch e tutores',
            self::AuditView => 'Ver o log de auditoria',
            self::StaffManage => 'Gerenciar a equipe',
        };
    }

    /** Permissão que vale por mundo: membro restrito a alguns mundos só a usa nesses mundos. */
    public function isWorldScoped(): bool
    {
        return in_array($this, [self::PlayersView, self::PlayersBan, self::PlayersSupport], true);
    }
}
