<?php

namespace App\Support;

/**
 * Tipo de PvP do mundo, lido do `worldType` do config.lua do Canary (OT_CANARY_CONFIG).
 *
 * O Canary aceita expert-pvp, retro-pvp, pvp (apelido de retro-pvp), no-pvp e pvp-enforced. O client fala em
 * números no login (`pvptype`: 0 Open, 1 Optional, 2 Hardcore, 3 Retro Open, 4 Retro Hardcore) e em texto no
 * serviço de criação de conta ("Open PvP", "Optional PvP"…).
 */
class CanaryWorld
{
    public const PVP_TYPES = [
        0 => 'Open PvP',
        1 => 'Optional PvP',
        2 => 'Hardcore PvP',
        3 => 'Retro Open PvP',
        4 => 'Retro Hardcore PvP',
    ];

    private const WORLD_TYPES = [
        'expert-pvp' => 0,
        'retro-pvp' => 3,
        'pvp' => 3,
        'no-pvp' => 1,
        'pvp-enforced' => 2,
    ];

    /** Número do tipo de PvP. OT_WORLD_PVP_TYPE (texto) tem prioridade sobre o config.lua. */
    public static function pvpType(): int
    {
        $override = config('ot.account_creation.world_pvp_type');
        if ($override && ($number = array_search($override, self::PVP_TYPES, true)) !== false) {
            return $number;
        }

        return self::WORLD_TYPES[self::configWorldType() ?? ''] ?? 0;
    }

    public static function pvpTypeName(): string
    {
        return self::PVP_TYPES[self::pvpType()];
    }

    /** Valor de `worldType` no config.lua, ou null se o arquivo não estiver configurado. */
    public static function configWorldType(): ?string
    {
        $path = config('ot.client.canary_config');
        if (! $path || ! is_file($path)) {
            return null;
        }

        $config = (string) file_get_contents($path);
        if (preg_match('/^\s*worldType\s*=\s*"([^"]+)"/mi', $config, $match) !== 1) {
            return null;
        }

        return strtolower($match[1]);
    }
}
