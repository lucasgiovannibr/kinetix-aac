<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShopOrder extends Model
{
    public const STATUSES = ['pending' => 'Aguardando pagamento', 'paid' => 'Pago', 'failed' => 'Falhou', 'expired' => 'Expirado'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['paid_at' => 'datetime', 'coins_credited_at' => 'datetime', 'vip_credited_at' => 'datetime'];
    }

    /** Pago, mas ainda falta creditar algo (VIP espera a conta sair do jogo). */
    public function awaitingCredit(): bool
    {
        return $this->status === 'paid' && (($this->coins && ! $this->coins_credited_at) || ($this->vip_days && ! $this->vip_credited_at));
    }
}
