<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Rankings a partir das tabelas do Canary. Só as categorias que o banco guarda; as do original que dependem de
 * sistemas próprios (Drome, Passe de Batalha, Prestígio, Exp Hoje…) ficam de fora.
 * Resultado em cache por alguns minutos, como o "Última atualização" do original.
 */
class Highscores
{
    public const LIMIT = 1000;

    public const PER_PAGE = 50;

    /** chave => [rótulo, coluna/expressão, título da coluna de valor] */
    public const CATEGORIES = [
        'experience' => ['Experiência', 'players.experience', 'Experiência'],
        'magic' => ['Magic Level', 'players.maglevel', 'Magic Level'],
        'shielding' => ['Shielding', 'players.skill_shielding', 'Skill'],
        'distance' => ['Distance', 'players.skill_dist', 'Skill'],
        'sword' => ['Sword', 'players.skill_sword', 'Skill'],
        'axe' => ['Axe', 'players.skill_axe', 'Skill'],
        'club' => ['Club', 'players.skill_club', 'Skill'],
        'fist' => ['Fist', 'players.skill_fist', 'Skill'],
        'fishing' => ['Fishing', 'players.skill_fishing', 'Skill'],
        'charmtotalpoints' => ['Total de Pontos de Charm', 'player_charms.max_charm_points', 'Pontos'],
        'bosstotalpoints' => ['Total de Pontos de Boss', 'players.boss_points', 'Pontos'],
    ];

    /** filtro => [rótulo, ids de vocação no Canary] (valores iguais aos do original) */
    public const VOCATIONS = [
        0 => ['Todas Vocações', null],
        1 => ['Nenhuma', [0]],
        2 => ['Sorcerers', [1, 5]],
        3 => ['Druids', [2, 6]],
        4 => ['Paladins', [3, 7]],
        5 => ['Knights', [4, 8]],
        9 => ['Monks', [9, 10]],
    ];

    /** Tipos de mundo mostrados como filtro (o original agrupa Retro Open e Retro Hardcore). */
    public const WORLD_TYPES = ['open' => ['Open PvP', [0]], 'optional' => ['Optional PvP', [1]], 'retro' => ['Retro PvP', [3, 4]]];

    /**
     * @param  string[]  $worldTypes
     * @return array{rows: Collection, updated_at: Carbon}
     */
    public static function get(string $category, int $vocation, array $worldTypes = []): array
    {
        sort($worldTypes);
        $key = 'highscores:'.$category.':'.$vocation.':'.implode(',', $worldTypes);

        // Só arrays e números no cache: o cache do Laravel não desserializa objetos (cache.serializable_classes).
        $cached = Cache::remember($key, now()->addMinutes((int) config('ot.highscores.cache_minutes', 5)), fn () => [
            'rows' => static::query($category, $vocation, $worldTypes)->map(fn ($r) => (array) $r)->all(),
            'updated_at' => time(),
        ]);

        return [
            'rows' => collect($cached['rows'])->map(fn ($r) => (object) $r),
            'updated_at' => Carbon::createFromTimestamp($cached['updated_at'])->setTimezone(config('app.timezone')),
        ];
    }

    private static function query(string $category, int $vocation, array $worldTypes): Collection
    {
        // Um único mundo: se o tipo dele não estiver entre os marcados, não há resultado.
        if ($worldTypes) {
            $pvp = CanaryWorld::pvpType();
            $allowed = collect($worldTypes)->flatMap(fn ($t) => self::WORLD_TYPES[$t][1] ?? [])->all();
            if (! in_array($pvp, $allowed, true)) {
                return collect();
            }
        }

        [, $column] = self::CATEGORIES[$category];
        $q = DB::connection('canary')->table('players')
            ->select('players.id', 'players.name', 'players.vocation', 'players.level')
            ->selectRaw("{$column} as value")
            ->where('players.deletion', 0)
            ->where('players.group_id', '<', (int) config('ot.highscores.max_group_id', 4))
            ->whereNotIn('players.name', (array) config('ot.highscores.hidden_names', []));

        if (str_starts_with($column, 'player_charms.')) {
            $q->join('player_charms', 'player_charms.player_id', '=', 'players.id');
        }
        if ($ids = self::VOCATIONS[$vocation][1] ?? null) {
            $q->whereIn('players.vocation', $ids);
        }

        // Desempate como no tibia.com: quem tem mais experiência fica na frente.
        return $q->orderByDesc('value')->orderByDesc('players.experience')->orderBy('players.name')
            ->limit(self::LIMIT)->get()
            ->map(fn ($r) => (object) [
                'name' => $r->name,
                'vocation' => config('ot.vocations')[$r->vocation] ?? 'Desconhecida',
                'level' => (int) $r->level,
                'value' => (int) $r->value,
            ]);
    }
}
