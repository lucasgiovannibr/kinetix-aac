<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Cadastro dos mundos do servidor. É o único lugar que o site consulta para saber nome, endereço e config.lua
 * de um mundo: nada de ler `ot.client.world_name` direto.
 *
 * Com `ot.worlds.list` vazio, o servidor tem um mundo só, montado das chaves antigas (`OT_WORLD_NAME`,
 * `OT_GAME_HOST`, `OT_CANARY_CONFIG`…). Para vários mundos, preencha a lista (ver config/ot.php).
 */
class Worlds
{
    /** @return Collection<int, World> */
    public static function all(): Collection
    {
        $list = (array) config('ot.worlds.list', []);

        if ($list === []) {
            return collect([self::legacyWorld()]);
        }

        return collect($list)->map(fn (array $data) => World::fromArray($data))->values();
    }

    /** Mundo padrão: o primeiro da lista. É o usado pelas páginas que ainda não escolhem mundo. */
    public static function default(): World
    {
        return self::all()->first();
    }

    public static function find(string $slug): ?World
    {
        $slug = strtolower($slug);

        return self::all()->first(fn (World $world) => $world->slug === $slug || strtolower($world->name) === $slug);
    }

    public static function findById(int $id): ?World
    {
        return self::all()->first(fn (World $world) => $world->id === $id);
    }

    /** O servidor tem mais de um mundo? Páginas usam isso para mostrar (ou não) o seletor de mundo. */
    public static function isMultiWorld(): bool
    {
        return self::all()->count() > 1;
    }

    private static function legacyWorld(): World
    {
        $client = (array) config('ot.client');
        $creation = (array) config('ot.account_creation');

        return World::fromArray([
            'id' => 0,
            'name' => (string) ($client['world_name'] ?? 'OT Server'),
            'game_host' => $client['game_host'] ?? '127.0.0.1',
            'game_port' => $client['game_port'] ?? 7172,
            'location' => $client['location'] ?? 'BRA',
            'region' => $creation['world_region'] ?? 'South America',
            'pvp_type' => $creation['world_pvp_type'] ?? null,
            'canary_config' => $client['canary_config'] ?? null,
            'created_at' => config('ot.worlds.created_at'),
            'creation_timestamp' => $creation['world_creation'] ?? 0,
        ]);
    }
}
