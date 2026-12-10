<?php

namespace App\Support;

use App\Enums\StaffPermission;
use App\Models\Canary\Account;
use App\Models\ShopOrder;
use App\Models\Ticket;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Busca rápida do painel (Ctrl+K): contas, personagens, tickets e pedidos num lugar só.
 * Cada grupo só aparece para quem tem a permissão da tela de destino. As páginas do menu são filtradas no navegador.
 */
class AdminSearch
{
    /** Resultados por grupo. */
    public const PER_GROUP = 5;

    /** Menor busca aceita (números de conta, ticket e pedido valem com 1 dígito). */
    public const MIN_LENGTH = 2;

    /**
     * @return list<array{label: string, items: list<array{label: string, hint: string, icon: string, href: string}>}>
     */
    public static function run(Account $staff, string $term): array
    {
        $term = trim(ltrim(trim($term), '#'));
        if ($term === '' || (! ctype_digit($term) && mb_strlen($term) < self::MIN_LENGTH)) {
            return [];
        }

        $canSeePlayers = Gate::forUser($staff)->allows(StaffPermission::PlayersView->value, Worlds::default());
        $groups = [];

        if ($canSeePlayers) {
            $groups[] = ['label' => 'Contas', 'items' => self::accounts($term)];
            $groups[] = ['label' => 'Personagens', 'items' => self::characters($term)];
        }
        if (Gate::forUser($staff)->allows(StaffPermission::TicketsReply->value)) {
            $groups[] = ['label' => 'Tickets', 'items' => self::tickets($term)];
        }
        if (ctype_digit($term) && Gate::forUser($staff)->allows(StaffPermission::PaymentsView->value)) {
            $groups[] = ['label' => 'Pagamentos', 'items' => self::orders((int) $term)];
        }

        $groups = array_values(array_filter($groups, fn (array $group) => $group['items'] !== []));

        $more = [];
        if ($canSeePlayers) {
            $more[] = ['label' => "Todas as contas com \"{$term}\"", 'hint' => 'Busca completa em Contas', 'icon' => 'user-search', 'href' => route('admin.players', ['q' => $term])];
            $more[] = ['label' => "Quem tem o item \"{$term}\"", 'hint' => 'Busca de itens', 'icon' => 'package-search', 'href' => route('admin.items', ['q' => $term])];
        }
        if (Gate::forUser($staff)->allows(StaffPermission::TicketsReply->value)) {
            $more[] = ['label' => "Tickets com \"{$term}\"", 'hint' => 'Busca completa em Tickets', 'icon' => 'life-buoy', 'href' => route('admin.tickets', ['search' => $term])];
        }
        if ($more) {
            $groups[] = ['label' => 'Buscar em', 'items' => $more];
        }

        return $groups;
    }

    /** @return list<array{label: string, hint: string, icon: string, href: string}> */
    private static function accounts(string $term): array
    {
        $like = '%'.addcslashes($term, '%_\\').'%';

        return DB::connection('canary')->table('accounts')
            ->where(fn ($q) => $q->when(ctype_digit($term), fn ($q) => $q->orWhere('id', (int) $term))
                ->orWhere('name', 'like', $like)->orWhere('email', 'like', $like))
            ->orderByRaw('CASE WHEN id = ? THEN 0 ELSE 1 END', [ctype_digit($term) ? (int) $term : 0])
            ->orderByDesc('id')->limit(self::PER_GROUP)->get(['id', 'name', 'email'])
            ->map(fn ($a) => [
                'label' => (string) $a->name, 'hint' => "Conta {$a->id} · {$a->email}", 'icon' => 'user',
                'href' => route('admin.players.show', $a->id),
            ])->all();
    }

    /** @return list<array{label: string, hint: string, icon: string, href: string}> */
    private static function characters(string $term): array
    {
        $like = '%'.addcslashes($term, '%_\\').'%';
        $vocations = (array) config('ot.vocations');

        return DB::connection('canary')->table('players')->where('deletion', 0)->where('name', 'like', $like)
            ->orderByRaw('CASE WHEN name = ? THEN 0 ELSE 1 END', [$term])->orderByDesc('level')
            ->limit(self::PER_GROUP)->get(['name', 'level', 'vocation', 'account_id'])
            ->map(fn ($p) => [
                'label' => (string) $p->name,
                'hint' => implode(' · ', array_filter([$vocations[$p->vocation] ?? null, 'Level '.DisplayNumber::format($p->level), "Conta {$p->account_id}"])),
                'icon' => 'swords', 'href' => route('admin.players.show', ['account' => $p->account_id, 'tab' => 'characters']),
            ])->all();
    }

    /** @return list<array{label: string, hint: string, icon: string, href: string}> */
    private static function tickets(string $term): array
    {
        $like = '%'.addcslashes($term, '%_\\').'%';

        return Ticket::query()
            ->where(fn ($q) => $q->when(ctype_digit($term), fn ($q) => $q->orWhere('id', (int) $term))
                ->orWhere('subject', 'like', $like)->orWhere('character_name', 'like', $like))
            ->orderByRaw('CASE WHEN id = ? THEN 0 ELSE 1 END', [ctype_digit($term) ? (int) $term : 0])
            ->latest('id')->limit(self::PER_GROUP)->get()
            ->map(fn (Ticket $t) => [
                'label' => "#{$t->id} {$t->subject}", 'hint' => $t->statusLabel().($t->character_name ? " · {$t->character_name}" : ''),
                'icon' => 'life-buoy', 'href' => route('admin.tickets.show', $t),
            ])->all();
    }

    /** @return list<array{label: string, hint: string, icon: string, href: string}> */
    private static function orders(int $id): array
    {
        $order = ShopOrder::find($id);

        return $order ? [[
            'label' => "Pedido #{$order->id} · {$order->product_name}",
            'hint' => (ShopOrder::STATUSES[$order->status] ?? $order->status).' · '.Shop::money((int) $order->amount, $order->currency)." · Conta {$order->account_id}",
            'icon' => 'receipt', 'href' => route('admin.payments.show', $order),
        ]] : [];
    }
}
