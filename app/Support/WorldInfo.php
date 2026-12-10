<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Dados de um mundo (padrão: o mundo principal), usados em /worlds e na criação de personagem. */
class WorldInfo
{
    public const LOCATIONS = ['BRA' => 'América do Sul', 'USA' => 'América do Norte', 'EUR' => 'Europa', 'OCE' => 'Oceania'];

    public static function get(?World $world = null): array
    {
        $world ??= Worlds::default();
        $db = DB::connection('canary');
        $created = $world->createdAt ?: (($first = $db->table('accounts')->where('creation', '>', 0)->min('creation')) ? date('Y-m-d', $first) : null);
        $location = $world->location;

        return [
            'name' => $world->name,
            'online' => $db->table('players_online')->count(),
            'record' => (int) $db->table('server_config')->where('config', 'players_record')->value('value'),
            'pvp' => CanaryWorld::pvpTypeName($world),
            'location' => self::LOCATIONS[$location] ?? $location,
            'created' => $created ? Carbon::parse($created)->locale('pt_BR') : null,
            'up' => self::serverUp($world),
        ];
    }

    /** O servidor de jogo aceita conexões? (cache de 30s para não testar a cada visita) */
    public static function serverUp(?World $world = null): bool
    {
        $world ??= Worlds::default();
        $key = $world->id === 0 ? 'world.server_up' : "world.{$world->id}.server_up";

        return Cache::remember($key, 30, fn () => self::probe($world));
    }

    /** Testa agora, sem cache, se a porta do jogo aceita conexão. */
    public static function probe(World $world): bool
    {
        $socket = @fsockopen($world->host, $world->port, $errno, $errstr, 2.0);
        if ($socket) {
            fclose($socket);

            return true;
        }

        return false;
    }
}
