<?php

namespace App\Support;

/**
 * Tipo de PvP do mundo, lido do `worldType` do config.lua do Canary (OT_CANARY_CONFIG).
 *
 * Aceita os 5 nomes oficiais (open-pvp, optional-pvp, hardcore-pvp, retro-open-pvp, retro-hardcore-pvp) e os
 * nomes antigos do Canary (expert-pvp, retro-pvp, pvp, no-pvp, pvp-enforced). O client fala em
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
        'open-pvp' => 0,
        'expert-pvp' => 0,
        'optional-pvp' => 1,
        'no-pvp' => 1,
        'hardcore-pvp' => 2,
        'pvp-enforced' => 2,
        'retro-open-pvp' => 3,
        'retro-pvp' => 3,
        'pvp' => 3,
        'retro-hardcore-pvp' => 4,
    ];

    /** Número do tipo de PvP do mundo (padrão: o mundo principal). O `pvp_type` do mundo (texto) tem prioridade sobre o config.lua. */
    public static function pvpType(?World $world = null): int
    {
        $world ??= Worlds::default();
        if ($world->pvpType && ($number = array_search($world->pvpType, self::PVP_TYPES, true)) !== false) {
            return $number;
        }

        return self::WORLD_TYPES[self::configWorldType($world) ?? ''] ?? 0;
    }

    public static function pvpTypeName(?World $world = null): string
    {
        return self::PVP_TYPES[self::pvpType($world)];
    }

    /** Valor de `worldType` no config.lua do mundo, ou null se o arquivo não estiver configurado. */
    public static function configWorldType(?World $world = null): ?string
    {
        $path = ($world ?? Worlds::default())->canaryConfig;
        if (! $path || ! is_file($path)) {
            return null;
        }

        $config = (string) file_get_contents($path);
        if (preg_match('/^\s*worldType\s*=\s*"([^"]+)"/mi', $config, $match) !== 1) {
            return null;
        }

        return strtolower($match[1]);
    }

    /** Valor cru de uma chave do config.lua do mundo (sem aspas), ou null se o arquivo ou a chave não existir. */
    public static function configValue(string $key, ?World $world = null): ?string
    {
        $path = ($world ?? Worlds::default())->canaryConfig;
        if (! $path || ! is_file($path)) {
            return null;
        }
        $pattern = '/^\s*'.preg_quote($key, '/').'\s*=\s*("([^"]*)"|[^\s\-]+)/mi';
        if (preg_match($pattern, (string) file_get_contents($path), $m) !== 1) {
            return null;
        }

        return ($m[2] ?? '') !== '' || str_starts_with($m[1], '"') ? $m[2] : $m[1];
    }
}
