@extends('layouts.app')

@section('title', 'Pedido #'.$order->id)

@section('content')
    <x-panel :title="'Pedido #'.$order->id" icon="coins">
        <x-slot:actions><x-button size="sm" :href="route('shop')">Voltar para a Loja</x-button></x-slot:actions>
        @include('shop._steps', ['step' => 3])

        <x-card class="text-center">
            @if ($order->status === 'paid' && $order->product_type === 'recovery_key')
                <p class="text-sm font-bold text-[var(--color-success)]">Pagamento confirmado!</p>
                <p class="mt-1 text-xs">A sua Recovery Key está pronta. Ela aparece uma única vez: anote agora.</p>
                <x-button size="sm" icon="key-round" :href="route('account.recovery-key')" class="mt-2">Ver minha Recovery Key</x-button>
            @elseif ($order->status === 'paid' && ! $order->awaitingCredit())
                <p class="text-sm font-bold text-[var(--color-success)]">Pagamento confirmado!</p>
                <p class="mt-1 text-xs">{{ $order->product_name }} já foi creditado na sua conta. Obrigado pelo apoio!</p>
            @elseif ($order->status === 'paid')
                <p class="text-sm font-bold text-[var(--color-success)]">Pagamento confirmado!</p>
                <p class="mt-1 text-xs">O tempo VIP entra assim que nenhum personagem da conta estiver online. Saia do jogo e ele será creditado em até um minuto.</p>
            @elseif ($cancelled)
                <p class="text-sm font-bold">Pagamento não concluído</p>
                <p class="mt-1 text-xs">Você saiu da página de pagamento. Nada foi cobrado.</p>
                <x-button size="sm" :href="route('shop.review', $order->product_id)" class="mt-2">Tentar de novo</x-button>
            @elseif ($order->status === 'pending')
                <p class="text-sm font-bold">Aguardando confirmação do pagamento</p>
                <p class="mt-1 text-xs">Assim que o Stripe confirmar, o produto é creditado automaticamente. Pagamentos por PIX ou boleto podem levar um pouco mais. Atualize esta página em instantes.</p>
            @else
                <p class="text-sm font-bold text-[var(--color-danger)]">{{ \App\Models\ShopOrder::STATUSES[$order->status] ?? $order->status }}</p>
                <p class="mt-1 text-xs">O pagamento não foi concluído. Nada foi creditado.</p>
            @endif
        </x-card>

        <x-table variant="info" class="mt-3">
            <tbody>
                <tr><th>Produto</th><td>{{ $order->product_name }}</td></tr>
                <tr><th>Valor</th><td>{{ \App\Support\Shop::money($order->amount, $order->currency) }}</td></tr>
                <tr><th>Criado em</th><td>{{ $order->created_at->setTimezone(config('app.timezone'))->format('d/m/Y H:i') }}</td></tr>
                @if ($order->paid_at)<tr><th>Pago em</th><td>{{ $order->paid_at->setTimezone(config('app.timezone'))->format('d/m/Y H:i') }}</td></tr>@endif
            </tbody>
        </x-table>
        <p class="mt-2 text-[10px] text-[var(--text-muted)]">Algum problema com a compra? <a href="{{ route('account.tickets.create', ['category' => 'payment']) }}" class="rt-link">Abra um ticket</a> informando o número do pedido.</p>
    </x-panel>
@endsection
