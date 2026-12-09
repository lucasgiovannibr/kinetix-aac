<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Dados do mundo (o servidor tem um único mundo), usados em /worlds e na criação de personagem. */
class WorldInfo
{
    public const LOCATIONS = ['BRA' => 'América do Sul', 'USA' => 'América do Norte', 'EUR' => 'Europa', 'OCE' => 'Oceania'];

    public static function get(): array
    {
        $db = DB::connection('canary');
        $created = config('ot.worlds.created_at') ?: (($first = $db->table('accounts')->where('creation', '>', 0)->min('creation')) ? date('Y-m-d', $first) : null);
        $location = strtoupper((string) config('ot.client.location'));

        return [
            'name' => config('ot.client.world_name'),
            'online' => $db->table('players_online')->count(),
            'record' => (int) $db->table('server_config')->where('config', 'players_record')->value('value'),
            'pvp' => CanaryWorld::pvpTypeName(),
            'location' => self::LOCATIONS[$location] ?? $location,
            'created' => $created ? Carbon::parse($created)->locale('pt_BR') : null,
            'up' => self::serverUp(),
        ];
    }

    /** O servidor de jogo aceita conexões? (cache de 30s para não testar a cada visita) */
    public static function serverUp(): bool
    {
        return Cache::remember('world.server_up', 30, function () {
            $socket = @fsockopen(config('ot.client.game_host'), (int) config('ot.client.game_port'), $errno, $errstr, 1.0);
            if ($socket) {
                fclose($socket);

                return true;
            }

            return false;
        });
    }
}
