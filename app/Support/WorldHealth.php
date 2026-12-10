<?php

namespace App\Support;

use App\Models\WorldSnapshot;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Histórico de online e saúde dos mundos, montado dos retratos que ot:snapshot-worlds grava a cada 5 minutos.
 * Queda = retratos seguidos em que a porta do jogo não respondeu. Intervalo sem retrato nenhum (site ou agendador
 * parado) não conta como queda: não dá para saber como o mundo estava.
 */
class WorldHealth
{
    /** Retratos mais antigos que isso são apagados. */
    public const KEEP_DAYS = 180;

    /** Com o último retrato mais velho que isso, a tarefa parou: o painel avisa em vez de mostrar "no ar". */
    public const STALE_MINUTES = 15;

    /**
     * Retrata todos os mundos agora e apaga os retratos antigos.
     *
     * @return Collection<int, WorldSnapshot>
     */
    public static function record(): Collection
    {
        $now = now()->startOfMinute();
        $online = DB::connection('canary')->table('players_online')->count();

        $snapshots = Worlds::all()->map(function (World $world) use ($now, $online) {
            $up = WorldInfo::probe($world);

            return WorldSnapshot::create(['world_id' => $world->id, 'up' => $up, 'online' => $up ? $online : 0, 'taken_at' => $now]);
        });

        WorldSnapshot::where('taken_at', '<', now()->subDays(self::KEEP_DAYS))->delete();

        return $snapshots;
    }

    /**
     * Pico de online por hora nas últimas N horas (hora sem retrato = null).
     *
     * @return list<array{label: string, value: ?int}>
     */
    public static function hourly(World $world, int $hours = 24): array
    {
        $start = now()->startOfHour()->subHours($hours - 1);
        $byHour = self::snapshots($world, $start)->groupBy(fn (WorldSnapshot $s) => $s->taken_at->format('Y-m-d H'));

        return collect(range(0, $hours - 1))->map(function (int $i) use ($start, $byHour) {
            $hour = $start->copy()->addHours($i);

            return ['label' => $hour->format('d/m H').'h', 'value' => $byHour->get($hour->format('Y-m-d H'))?->max('online')];
        })->all();
    }

    /**
     * Pico e média de online por dia nos últimos N dias (dia sem retrato = null).
     *
     * @return list<array{label: string, value: ?int, average: ?int}>
     */
    public static function daily(World $world, int $days = 30): array
    {
        $start = today()->subDays($days - 1);
        $byDay = self::snapshots($world, $start)->groupBy(fn (WorldSnapshot $s) => $s->taken_at->toDateString());

        return collect(range(0, $days - 1))->map(function (int $i) use ($start, $byDay) {
            $day = $start->copy()->addDays($i);
            $snapshots = $byDay->get($day->toDateString());

            return ['label' => $day->format('d/m'), 'value' => $snapshots?->max('online'), 'average' => $snapshots ? (int) round($snapshots->avg('online')) : null];
        })->all();
    }

    /**
     * Resumo dos últimos N dias: pico (com o horário), média, tempo no ar e o último retrato.
     *
     * @return array{peak: ?WorldSnapshot, average: ?int, uptime: ?float, latest: ?WorldSnapshot, stale: bool, downSince: ?Carbon}
     */
    public static function summary(World $world, int $days = 7): array
    {
        $snapshots = self::snapshots($world, now()->subDays($days));
        $latest = WorldSnapshot::where('world_id', $world->id)->latest('taken_at')->first();

        return [
            'peak' => $snapshots->sortByDesc('online')->first(),
            'average' => $snapshots->isEmpty() ? null : (int) round($snapshots->avg('online')),
            'uptime' => $snapshots->isEmpty() ? null : round($snapshots->where('up', true)->count() / $snapshots->count() * 100, 2),
            'latest' => $latest,
            'stale' => ! $latest || $latest->taken_at->lt(now()->subMinutes(self::STALE_MINUTES)),
            'downSince' => self::downSince($world),
        ];
    }

    /**
     * Quedas dos últimos N dias, da mais nova para a mais antiga. `end` null = ainda fora do ar.
     *
     * @return Collection<int, array{start: Carbon, end: ?Carbon, minutes: int}>
     */
    public static function outages(World $world, int $days = 30): Collection
    {
        $outages = [];
        $current = null;

        foreach (self::snapshots($world, now()->subDays($days)) as $snapshot) {
            if (! $snapshot->up) {
                $current ??= ['start' => $snapshot->taken_at, 'end' => null];
            } elseif ($current) {
                $outages[] = ['end' => $snapshot->taken_at] + $current;
                $current = null;
            }
        }
        if ($current) {
            $outages[] = $current;
        }

        return collect($outages)->map(fn (array $o) => $o + ['minutes' => (int) $o['start']->diffInMinutes($o['end'] ?? now())])
            ->reverse()->values();
    }

    /** Desde quando o mundo está fora do ar: dois ou mais retratos seguidos sem resposta (null = no ar, falha isolada ou sem retrato recente). */
    public static function downSince(World $world): ?Carbon
    {
        $latest = WorldSnapshot::where('world_id', $world->id)->latest('taken_at')->first();
        if (! $latest || $latest->up || $latest->taken_at->lt(now()->subMinutes(self::STALE_MINUTES))) {
            return null;
        }

        $lastUp = WorldSnapshot::where('world_id', $world->id)->where('up', true)->max('taken_at');
        $firstDown = WorldSnapshot::where('world_id', $world->id)->where('up', false)
            ->when($lastUp, fn ($q) => $q->where('taken_at', '>', $lastUp))->min('taken_at');

        // Uma falha isolada de conexão não é queda: só conta com dois retratos seguidos sem resposta.
        if (WorldSnapshot::where('world_id', $world->id)->where('taken_at', '>=', $firstDown)->count() < 2) {
            return null;
        }

        return Carbon::parse($firstDown);
    }

    /**
     * Mundos fora do ar agora (ver downSince).
     *
     * @return Collection<int, array{world: World, since: Carbon}>
     */
    public static function down(): Collection
    {
        return Worlds::all()->map(fn (World $world) => ['world' => $world, 'since' => self::downSince($world)])
            ->filter(fn (array $d) => $d['since'] !== null)->values();
    }

    /** @return Collection<int, WorldSnapshot> */
    private static function snapshots(World $world, Carbon $since): Collection
    {
        return WorldSnapshot::where('world_id', $world->id)->where('taken_at', '>=', $since)->orderBy('taken_at')->get();
    }
}
