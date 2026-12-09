<?php

namespace App\Console\Commands;

use App\Models\ShopOrder;
use App\Support\Shop;
use Illuminate\Console\Command;

class CreditShopOrders extends Command
{
    protected $signature = 'ot:shop-credit';

    protected $description = 'Credita VIP de pedidos pagos que esperavam a conta sair do jogo';

    public function handle(): int
    {
        $pending = ShopOrder::where('status', 'paid')->where(fn ($q) => $q
            ->where(fn ($q) => $q->where('coins', '>', 0)->whereNull('coins_credited_at'))
            ->orWhere(fn ($q) => $q->where('vip_days', '>', 0)->whereNull('vip_credited_at')))->get();
        $pending->each(fn ($o) => Shop::credit($o));
        $this->info("Pedidos verificados: {$pending->count()}");

        return self::SUCCESS;
    }
}
