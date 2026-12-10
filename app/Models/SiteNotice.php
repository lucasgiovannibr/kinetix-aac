<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

/**
 * Aviso no topo de todas as páginas do site (manutenção, evento, problema). Aparece de starts_at até ends_at
 * (sem fim = até alguém encerrar). Fechável: o jogador fecha e não vê mais aquele aviso; editar o aviso faz ele voltar.
 */
class SiteNotice extends Model
{
    protected $guarded = [];

    /** Tipos: chave => [nome, ícone, tipo do <x-alert>]. */
    public const TYPES = [
        'info' => ['Informação', 'info', 'info'],
        'warning' => ['Atenção', 'triangle-alert', 'warning'],
        'danger' => ['Urgente', 'octagon-alert', 'error'],
        'success' => ['Novidade', 'sparkles', 'success'],
    ];

    /** Cookie com os avisos que o jogador fechou (lido no servidor para o aviso nem chegar à página). */
    public const DISMISS_COOKIE = 'dismissed_notices';

    private const CACHE_KEY = 'site-notices.upcoming';

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'dismissible' => 'boolean'];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(Canary\Account::class, 'created_by');
    }

    /** No ar agora. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('starts_at', '<=', now())->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }

    /** active | scheduled | ended */
    public function state(): string
    {
        return match (true) {
            $this->ends_at !== null && $this->ends_at->isPast() => 'ended',
            $this->starts_at->isFuture() => 'scheduled',
            default => 'active',
        };
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type][0] ?? $this->type;
    }

    /** Identifica a versão do aviso: editar muda a chave, e quem tinha fechado volta a ver. */
    public function dismissKey(): string
    {
        return $this->id.'-'.$this->updated_at?->timestamp;
    }

    /**
     * O que o componente <x-site-notice> precisa (dados simples, que podem ir para o cache).
     *
     * @return array{key: string, message: string, type: string, icon: string, alert: string, link_url: ?string, link_label: ?string, dismissible: bool}
     */
    public function toDisplay(): array
    {
        return [
            'key' => $this->dismissKey(), 'message' => $this->message, 'type' => $this->type,
            'icon' => self::TYPES[$this->type][1] ?? 'info', 'alert' => self::TYPES[$this->type][2] ?? 'info',
            'link_url' => $this->link_url, 'link_label' => $this->link_label, 'dismissible' => $this->dismissible,
        ];
    }

    /**
     * Avisos para mostrar agora, sem os que o jogador fechou. O cache guarda os que estão no ar ou ainda vão
     * começar (só dados simples) e o horário é conferido a cada página, então início e fim valem na hora.
     *
     * @param  list<string>  $dismissed  chaves de dismissKey() que o jogador fechou
     * @return list<array{key: string, message: string, type: string, icon: string, alert: string, link_url: ?string, link_label: ?string, dismissible: bool}>
     */
    public static function visible(array $dismissed = []): array
    {
        $notices = Cache::remember(self::CACHE_KEY, 300, fn () => self::query()
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->orderByRaw("CASE type WHEN 'danger' THEN 0 WHEN 'warning' THEN 1 ELSE 2 END")->orderByDesc('starts_at')
            ->get()->map(fn (self $n) => $n->toDisplay() + ['starts' => $n->starts_at->timestamp, 'ends' => $n->ends_at?->timestamp])->all());
        $now = now()->timestamp;

        return array_values(array_map(
            fn (array $n) => array_diff_key($n, ['starts' => 0, 'ends' => 0]),
            array_filter($notices, fn (array $n) => $n['starts'] <= $now && ($n['ends'] === null || $n['ends'] > $now)
                && ! ($n['dismissible'] && in_array($n['key'], $dismissed, true))),
        ));
    }
}
