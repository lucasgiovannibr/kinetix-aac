<?php

namespace App\Support;

/**
 * Lê o config.lua (OT_CANARY_CONFIG) e o data/stages.lua do Canary para a página "Info do Servidor".
 * Só lê valores simples (número, texto, booleano e produtos como 24 * 60 * 60 * 1000).
 */
class ServerInfo
{
    /** @var array<string, array<string, mixed>> */
    private static array $cache = [];

    /** @return array<string, mixed> */
    public static function config(): array
    {
        return static::parse((string) config('ot.client.canary_config'));
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return static::config()[$key] ?? $default;
    }

    /**
     * Estágios de experiência, skill e magic do stages.lua.
     *
     * @return array<string, array<int, array{from:int, to:?int, multiplier:float}>>
     */
    public static function stages(): array
    {
        $path = config('ot.server_info.stages_lua') ?: static::guessStagesPath();
        if (! $path || ! is_file($path)) {
            return [];
        }

        $lua = (string) file_get_contents($path);
        $out = [];
        foreach (['experience' => 'experienceStages', 'skill' => 'skillsStages', 'magic' => 'magicLevelStages'] as $key => $table) {
            if (! preg_match('/'.$table.'\s*=\s*\{(.*?)\n\}/s', $lua, $m)) {
                continue;
            }
            preg_match_all('/\{([^{}]*)\}/s', $m[1], $entries);
            foreach ($entries[1] as $entry) {
                $field = fn ($name) => preg_match('/\b'.$name.'\s*=\s*([\d.]+)/', $entry, $f) ? (float) $f[1] : null;
                if (($min = $field('minlevel')) === null || ($mult = $field('multiplier')) === null) {
                    continue;
                }
                $max = $field('maxlevel');
                $out[$key][] = ['from' => (int) $min, 'to' => $max === null ? null : (int) $max, 'multiplier' => $mult];
            }
        }

        return $out;
    }

    /** @return array<string, mixed> */
    private static function parse(string $path): array
    {
        if ($path === '' || ! is_file($path)) {
            return [];
        }
        if (isset(self::$cache[$path])) {
            return self::$cache[$path];
        }

        $values = [];
        foreach (preg_split('/\R/', (string) file_get_contents($path)) as $line) {
            $line = preg_replace('/--.*$/', '', $line);
            if (! preg_match('/^\s*([A-Za-z_]\w*)\s*=\s*(.+?)\s*$/', $line, $m)) {
                continue;
            }
            $raw = $m[2];
            if (preg_match('/^"(.*)"$/', $raw, $s) || preg_match("/^'(.*)'$/", $raw, $s)) {
                $values[$m[1]] = $s[1];
            } elseif ($raw === 'true' || $raw === 'false') {
                $values[$m[1]] = $raw === 'true';
            } elseif (preg_match('/^[\d.]+(\s*\*\s*[\d.]+)*$/', $raw)) {
                $values[$m[1]] = array_product(array_map('floatval', preg_split('/\s*\*\s*/', $raw)));
            }
        }

        return self::$cache[$path] = $values;
    }

    private static function guessStagesPath(): ?string
    {
        $config = (string) config('ot.client.canary_config');

        return $config !== '' ? dirname($config).'/data/stages.lua' : null;
    }

    /** 1.5 => "1.5x", 7 => "7x" */
    public static function multiplier(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.').'x';
    }
}
