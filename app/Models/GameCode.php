<?php

namespace App\Models;

use App\Models\Canary\Account;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GameCode extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }

    /**
     * Código no formato XXXX-XXXX-XXXX (sem caracteres que se confundem).
     * Com prefixo: PREFIXO-XXXX-XXXX (ex.: NATAL-7K2P-QW9M), bom para lotes de evento.
     */
    public static function newCode(?string $prefix = null): string
    {
        $prefix = self::key((string) $prefix);
        do {
            $raw = '';
            for ($i = 0; $i < ($prefix === '' ? 12 : 8); $i++) {
                $raw .= 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'[random_int(0, 31)];
            }
            $code = ltrim($prefix.'-'.implode('-', str_split($raw, 4)), '-');
        } while (static::matching($code)->exists());

        return $code;
    }

    /** Só letras e números, em maiúsculas: é assim que dois códigos são comparados (hífens e caixa não importam). */
    public static function key(string $code): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code));
    }

    /** Código digitado pelo jogador: acha tanto XXXX-XXXX-XXXX quanto códigos personalizados (NATAL2026, NATAL-2026...). */
    public function scopeMatching(Builder $query, string $input): Builder
    {
        return $query->where(fn ($q) => $q->where('code', self::normalize($input))
            ->orWhereRaw("replace(code, '-', '') = ?", [self::key($input)]));
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'created_by');
    }

    /** Quantos códigos foram criados junto com este (1 quando não é de um lote). */
    public function batchSize(): int
    {
        return $this->batch ? static::where('batch', $this->batch)->count() : 1;
    }

    public static function normalize(string $code): string
    {
        $raw = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code));

        return implode('-', str_split($raw, 4));
    }

    /** active (ainda pode ser usado), used_up (sem usos sobrando) ou expired. */
    public function status(): string
    {
        return match (true) {
            $this->expires_at !== null && $this->expires_at->isPast() => 'expired',
            $this->uses >= $this->max_uses => 'used_up',
            default => 'active',
        };
    }

    public function statusLabel(): string
    {
        return ['active' => 'Ativo', 'used_up' => 'Esgotado', 'expired' => 'Expirado'][$this->status()];
    }

    public function statusVariant(): string
    {
        return ['active' => 'success', 'used_up' => 'neutral', 'expired' => 'danger'][$this->status()];
    }

    public function describe(): string
    {
        $parts = [];
        if ($this->vip_days) {
            $parts[] = "{$this->vip_days} ".($this->vip_days === 1 ? 'dia' : 'dias').' de VIP';
        }
        if ($this->coins) {
            $parts[] = number_format($this->coins, 0, ',', '.').' '.config('ot.shop.coins_name');
        }

        return implode(' + ', $parts) ?: 'Nada';
    }
}
