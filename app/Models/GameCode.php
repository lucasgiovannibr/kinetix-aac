<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class GameCode extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }

    /** Código no formato XXXX-XXXX-XXXX (sem caracteres que se confundem). */
    public static function newCode(): string
    {
        do {
            $raw = '';
            for ($i = 0; $i < 12; $i++) {
                $raw .= 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'[random_int(0, 31)];
            }
            $code = implode('-', str_split($raw, 4));
        } while (static::where('code', $code)->exists());

        return $code;
    }

    public static function normalize(string $code): string
    {
        $raw = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code));

        return implode('-', str_split($raw, 4));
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
