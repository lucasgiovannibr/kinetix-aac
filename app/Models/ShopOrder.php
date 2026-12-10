<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ShopOrder extends Model
{
    public const STATUSES = ['pending' => 'Aguardando pagamento', 'paid' => 'Pago', 'failed' => 'Falhou', 'expired' => 'Expirado'];

    /** Cor do selo de cada situação no painel. */
    public const STATUS_VARIANTS = ['pending' => 'warning', 'paid' => 'success', 'failed' => 'danger', 'expired' => 'neutral'];

    /** Tipos de produto (product_type). */
    public const TYPES = ['coins' => 'Coins', 'vip' => 'VIP', 'subscription' => 'Assinatura', 'recovery_key' => 'Recovery Key', 'gamecode' => 'Código de resgate'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['paid_at' => 'datetime', 'coins_credited_at' => 'datetime', 'vip_credited_at' => 'datetime', 'disputed_at' => 'datetime'];
    }

    /** Pedidos pagos em que ainda falta creditar coins ou VIP (a mesma regra de awaitingCredit(), para consultas). */
    public function scopeUncredited(Builder $query): Builder
    {
        return $query->where('status', 'paid')->where(fn ($q) => $q
            ->where(fn ($q) => $q->where('coins', '>', 0)->whereNull('coins_credited_at'))
            ->orWhere(fn ($q) => $q->where('vip_days', '>', 0)->whereNull('vip_credited_at')));
    }

    /** Pago, mas ainda falta creditar algo (VIP espera a conta sair do jogo). */
    public function awaitingCredit(): bool
    {
        return $this->status === 'paid' && (($this->coins && ! $this->coins_credited_at) || ($this->vip_days && ! $this->vip_credited_at));
    }
}
