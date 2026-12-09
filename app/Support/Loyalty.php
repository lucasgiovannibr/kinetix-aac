<?php

namespace App\Support;

use App\Models\Canary\Account;

/** Sistema de loyalty do Canary: pontos por dia de conta (e por dia VIP), título e bônus nas skills. */
class Loyalty
{
    /** Regras vindas do config.lua (com os padrões do Canary quando o arquivo não está configurado). */
    public static function rules(): array
    {
        $num = fn (string $key, float $default) => is_numeric($v = CanaryWorld::configValue($key)) ? (float) $v : $default;
        $enabled = CanaryWorld::configValue('loyaltyEnabled');

        return [
            'enabled' => $enabled === null ? true : strtolower($enabled) === 'true',
            'per_creation_day' => (int) $num('loyaltyPointsPerCreationDay', 1),
            'per_premium_spent' => (int) $num('loyaltyPointsPerPremiumDaySpent', 0),
            'per_premium_purchased' => (int) $num('loyaltyPointsPerPremiumDayPurchased', 0),
            'multiplier' => $num('loyaltyBonusPercentageMultiplier', 1.0),
        ];
    }

    /** Mesma conta de iologindata_load_player.cpp. */
    public static function points(Account $account, ?array $rules = null): int
    {
        $rules ??= self::rules();
        $ageDays = $account->creation > 0 ? intdiv(max(0, time() - (int) $account->creation), 86400) : 0;
        $purchased = (int) ($account->premdays_purchased ?? 0);
        $remaining = (int) ($account->premdays ?? 0);

        return $ageDays * $rules['per_creation_day']
            + max(0, $purchased - $remaining) * $rules['per_premium_spent']
            + $purchased * $rules['per_premium_purchased'];
    }

    /** Título atual, bônus (%) e o próximo título para uma pontuação. */
    public static function status(int $points, ?array $rules = null): array
    {
        $rules ??= self::rules();
        $title = null;
        $next = null;
        foreach (config('ot.loyalty.titles') as [$name, $need]) {
            if ($points >= $need) {
                $title = $name;
            } elseif (! $next) {
                $next = ['name' => $name, 'points' => $need];
            }
        }
        $bonus = 0;
        foreach (config('ot.loyalty.bonus') as [$min, $pct]) {
            if ($points >= $min) {
                $bonus = $pct;
            }
        }

        return ['points' => $points, 'title' => $title, 'bonus' => $bonus * $rules['multiplier'], 'next' => $next];
    }
}
