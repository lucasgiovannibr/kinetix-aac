<?php

namespace App\Support;

/**
 * Qual link do menu lateral corresponde à página atual. Vale para a página exata e para as subpáginas
 * (/guilds/Nome → Guildas, /legal/rules → Documentos Legais). Quando mais de um link serve, ganha o mais
 * específico (/bazaar/history não acende /bazaar). 'match' no item do menu acrescenta outros caminhos.
 */
class MenuState
{
    public static function activeHref(string $path): ?string
    {
        $path = '/'.trim($path, '/');
        $best = null;
        $bestLen = -1;

        foreach (config('ot.menu', []) as $items) {
            foreach ($items as $item) {
                if ($item['external'] ?? false) {
                    continue;
                }
                foreach (array_merge([$item['href']], $item['match'] ?? []) as $prefix) {
                    $prefix = '/'.trim($prefix, '/');
                    $hit = $path === $prefix || ($prefix !== '/' && str_starts_with($path, $prefix.'/'));
                    if ($hit && strlen($prefix) > $bestLen) {
                        $best = $item['href'];
                        $bestLen = strlen($prefix);
                    }
                }
            }
        }

        return $best;
    }
}
