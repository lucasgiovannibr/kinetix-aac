<?php

namespace App\Models;

use App\Support\EventCalendar;
use App\Support\Worlds;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Evento ou manutenção marcado pela equipe. Aparece no calendário do site e do client e, se pedido, num aviso no
 * topo do site antes e durante. É só informação: quem liga o evento ou para o servidor é o Canary.
 */
class ScheduledEvent extends Model
{
    public const MAINTENANCE = 'maintenance';

    /** Quando o aviso entra no topo do site: horas antes => rótulo. */
    public const NOTICE_HOURS = [1 => '1 hora antes', 6 => '6 horas antes', 24 => '1 dia antes', 48 => '2 dias antes', 72 => '3 dias antes', 168 => '7 dias antes'];

    /** Cores [escura, clara] no calendário do client do jogo. */
    public const CLIENT_COLORS = [
        'maintenance' => ['#8b1010', '#a01818'], 'special' => ['#235309', '#2f6b10'], 'seasonal' => ['#163d55', '#1d4f6e'],
        'bonus' => ['#16444f', '#1d5866'], 'global' => ['#601829', '#7a1f35'], 'boss' => ['#521860', '#6a1f7a'], 'pvp' => ['#5c4d0b', '#75620f'],
    ];

    private const CACHE_KEY = 'scheduled-events.notices';

    protected $guarded = [];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'world_id' => 'integer', 'notice_hours' => 'integer'];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(Canary\Account::class, 'created_by');
    }

    /** Acontecendo agora ou ainda por vir, do mais próximo ao mais distante. */
    public function scopeUpcoming(Builder $query): void
    {
        $query->where('ends_at', '>', now())->orderBy('starts_at')->orderBy('id');
    }

    /** active | scheduled | ended */
    public function state(): string
    {
        return match (true) {
            $this->ends_at->lte(now()) => 'ended',
            $this->starts_at->isFuture() => 'scheduled',
            default => 'active',
        };
    }

    public function isMaintenance(): bool
    {
        return $this->type === self::MAINTENANCE;
    }

    public function typeLabel(): string
    {
        return EventCalendar::TYPES[$this->type] ?? $this->type;
    }

    /** Nome do mundo, ou null quando vale para todos (ou só existe um). */
    public function worldLabel(): ?string
    {
        return $this->world_id && Worlds::isMultiWorld() ? Worlds::findById($this->world_id)?->name : null;
    }

    /** Existe manutenção marcada para agora neste mundo. */
    public static function maintenanceNow(int $worldId): bool
    {
        return self::where('type', self::MAINTENANCE)->where('starts_at', '<=', now())->where('ends_at', '>', now())
            ->where(fn ($q) => $q->whereNull('world_id')->orWhere('world_id', $worldId))->exists();
    }

    /**
     * Avisos da agenda para o topo do site agora, no formato do <x-site-notice>. O cache guarda só dados simples e o
     * horário é conferido a cada página. Antes do início dá para fechar; começou, o aviso volta, e o de manutenção não fecha.
     *
     * @param  list<string>  $dismissed  chaves que o jogador fechou
     * @return list<array{key: string, message: string, type: string, icon: string, alert: string, link_url: ?string, link_label: ?string, dismissible: bool}>
     */
    public static function notices(array $dismissed = []): array
    {
        $events = Cache::remember(self::CACHE_KEY, 300, fn () => self::upcoming()->whereNotNull('notice_hours')->get()->map(fn (self $e) => [
            'id' => $e->id, 'starts' => $e->starts_at->timestamp, 'ends' => $e->ends_at->timestamp, 'shows' => $e->starts_at->timestamp - $e->notice_hours * 3600,
            'before' => $e->noticeFor(false), 'during' => $e->noticeFor(true),
        ])->all());
        $now = now()->timestamp;

        return array_values(array_filter(array_map(
            fn (array $e) => $e['shows'] <= $now && $e['ends'] > $now ? $e[$e['starts'] <= $now ? 'during' : 'before'] : null, $events,
        ), fn (?array $notice) => $notice && ! ($notice['dismissible'] && in_array($notice['key'], $dismissed, true))));
    }

    /** @return array{key: string, message: string, type: string, icon: string, alert: string, link_url: ?string, link_label: ?string, dismissible: bool} */
    private function noticeFor(bool $started): array
    {
        $title = rtrim($this->title, '.!').($this->worldLabel() ? " ({$this->worldLabel()})" : '');
        $end = self::moment($this->ends_at, $started ? now() : $this->starts_at);
        $start = self::moment($this->starts_at);
        $type = $this->isMaintenance() ? 'warning' : 'success';

        return [
            // A versão muda a cada edição e quando o evento começa: quem fechou o aviso volta a ver.
            'key' => "e{$this->id}-{$this->updated_at?->timestamp}".($started ? '1' : '0'),
            'message' => match (true) {
                $this->isMaintenance() && $started => "Manutenção em andamento: {$title}. Volta prevista: {$end}.",
                $this->isMaintenance() => "Manutenção marcada para {$start}: {$title}. Volta prevista: {$end}.",
                $started => "Acontecendo agora: {$title}. Vai até {$end}.",
                default => "{$title}: de {$start} até {$end}.",
            },
            'type' => $type, 'icon' => $this->isMaintenance() ? 'wrench' : 'calendar-days', 'alert' => $type,
            'link_url' => route('events', ['month' => $this->starts_at->format('Y-m')], false), 'link_label' => 'Ver calendário',
            'dismissible' => ! ($this->isMaintenance() && $started),
        ];
    }

    /** "13/12 às 06:00", ou só "07:00" quando é no mesmo dia de $sameDayAs. */
    private static function moment(Carbon $date, ?Carbon $sameDayAs = null): string
    {
        return $date->format($sameDayAs && $date->isSameDay($sameDayAs) ? 'H:i' : 'd/m \à\s H:i');
    }
}
