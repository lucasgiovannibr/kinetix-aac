<?php

namespace App\Support;

use App\Models\Canary\Account;
use Illuminate\Support\Facades\DB;

/**
 * Badges da conta, com as mesmas regras do Canary (src/game/game.cpp e player_badge.cpp).
 * Torneios não existem no servidor, então essas badges nunca são desbloqueadas.
 */
class AccountBadges
{
    /** id => [nome, tipo, valor, descrição] */
    public const BADGES = [
        1 => ['Fledegeling Hero', 'age', 1, 'Conta com pelo menos 1 ano.'],
        2 => ['Veteran Hero', 'age', 5, 'Conta com pelo menos 5 anos.'],
        3 => ['Senior Hero', 'age', 10, 'Conta com pelo menos 10 anos.'],
        4 => ['Ancient Hero', 'age', 15, 'Conta com pelo menos 15 anos.'],
        5 => ['Exalted Hero', 'age', 20, 'Conta com pelo menos 20 anos.'],
        6 => ['Tibia Loyalist (Grade 1)', 'loyalty', 100, '100 pontos de loyalty.'],
        7 => ['Tibia Loyalist (Grade 2)', 'loyalty', 1000, '1.000 pontos de loyalty.'],
        8 => ['Tibia Loyalist (Grade 3)', 'loyalty', 5000, '5.000 pontos de loyalty.'],
        9 => ['Global Player (Grade 1)', 'levels', 500, 'Soma dos levels dos personagens da conta chega a 500.'],
        10 => ['Global Player (Grade 2)', 'levels', 1000, 'Soma dos levels dos personagens da conta chega a 1.000.'],
        11 => ['Global Player (Grade 3)', 'levels', 2000, 'Soma dos levels dos personagens da conta chega a 2.000.'],
        12 => ['Master Class (Grade 1)', 'vocations', 100, 'Um Knight, um Paladin, um Sorcerer e um Druid de level 100 ou mais.'],
        13 => ['Master Class (Grade 2)', 'vocations', 250, 'Um Knight, um Paladin, um Sorcerer e um Druid de level 250 ou mais.'],
        14 => ['Master Class (Grade 3)', 'vocations', 500, 'Um Knight, um Paladin, um Sorcerer e um Druid de level 500 ou mais.'],
        15 => ['Freshman of the Tournament', 'tournament', 1, 'Participar de 1 torneio.'],
        16 => ['Regular of the Tournament', 'tournament', 5, 'Participar de 5 torneios.'],
        17 => ['Hero of the Tournament', 'tournament', 10, 'Participar de 10 torneios.'],
        18 => ['Tournament Competitor', 'tournament', 1000, '1.000 pontos em torneios.'],
        19 => ['Tournament Challenger', 'tournament', 2500, '2.500 pontos em torneios.'],
        20 => ['Tournament Master', 'tournament', 5000, '5.000 pontos em torneios.'],
        21 => ['Tournament Champion', 'tournament', 10000, '10.000 pontos em torneios.'],
    ];

    /** Vocação base (como o Canary conta): 1 Sorcerer, 2 Druid, 3 Paladin, 4 Knight. Monks não contam. */
    private const BASE_VOCATION = [1 => 1, 5 => 1, 2 => 2, 6 => 2, 3 => 3, 7 => 3, 4 => 4, 8 => 4];

    /** Ids das badges desbloqueadas pela conta. */
    public static function unlocked(Account $account): array
    {
        $loyalty = Loyalty::points($account);
        $players = DB::connection('canary')->table('players')
            ->where('account_id', $account->id)->where('deletion', 0)->get(['level', 'vocation']);
        $levels = (int) $players->sum('level');

        $ids = [];
        foreach (self::BADGES as $id => [, $type, $amount]) {
            $ok = match ($type) {
                // O Canary calcula a idade a partir dos pontos de loyalty (pontos / 365).
                'age' => intdiv($loyalty, 365) >= $amount,
                'loyalty' => $loyalty >= $amount,
                'levels' => $levels >= $amount,
                'vocations' => count(array_unique($players->where('level', '>=', $amount)
                    ->map(fn ($p) => self::BASE_VOCATION[$p->vocation] ?? null)->filter()->all())) === 4,
                default => false,
            };
            if ($ok) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    /** Badges desbloqueadas que o dono deixou visíveis. */
    public static function visible(Account $account): array
    {
        $hidden = DB::table('account_badge_hidden')->where('account_id', $account->id)->pluck('badge_id')->map(fn ($v) => (int) $v)->all();

        return array_values(array_diff(self::unlocked($account), $hidden));
    }
}
