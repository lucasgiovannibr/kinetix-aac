@extends('layouts.app')

@section('title', 'Revisar Compra')

@section('content')
    @error('shop')<x-alert type="error" class="mb-3">{{ $message }}</x-alert>@enderror

    <x-panel title="Revisar Compra" icon="coins">
        <x-slot:actions><x-button size="sm" :href="$item['type'] === 'subscription' ? route('shop.subscriptions') : route('shop')">Voltar</x-button></x-slot:actions>
        @include('shop._notconfigured')
        @include('shop._steps', ['step' => 2])

        <x-table variant="info" class="mb-3">
            <tbody>
                <tr><th>Produto</th><td class="font-semibold">{{ $item['name'] }}</td></tr>
                @if ($item['coins'])<tr><th>{{ config('ot.shop.coins_name') }}</th><td>{{ number_format($item['coins'], 0, ',', '.') }}</td></tr>@endif
                @if ($item['days'])<tr><th>Tempo VIP</th><td>{{ $item['days'] }} dias</td></tr>@endif
                <tr><th>Conta</th><td>{{ auth()->user()->name }}</td></tr>
                <tr><th>Valor</th><td class="text-sm font-bold">{{ \App\Support\Shop::money($item['price']) }}{{ $item['type'] === 'subscription' ? ' / mês' : '' }}</td></tr>
            </tbody>
        </x-table>

        <x-card class="mb-3 text-[11px] space-y-1">
            <p>O pagamento é feito na página segura do <strong>Stripe</strong>. Os dados do pagamento não passam pelo nosso site.</p>
            @if ($item['coins'])<p>Os {{ config('ot.shop.coins_name') }} entram na conta assim que o pagamento for confirmado.</p>@endif
            @if ($item['days'])<p>O tempo VIP é creditado quando o pagamento for confirmado e nenhum personagem da conta estiver online. Se estiver jogando, ele entra logo depois que você sair do jogo.</p>@endif
            @if ($item['type'] === 'subscription')<p>A assinatura é cobrada todo mês até você cancelar na página de Assinaturas. Cancelando, os benefícios continuam até o fim do mês já pago.</p>@endif
        </x-card>

        <form method="POST" action="{{ route('shop.checkout', $item['id']) }}" class="space-y-3">
            @csrf
            <label class="flex items-start gap-2 text-xs">
                <input type="checkbox" name="terms" value="1" class="mt-0.5" required>
                <span>Li e aceito o <a href="{{ route('legal.show', 'agreement') }}" class="rt-link" target="_blank">Contrato de Serviço</a> e o <a href="{{ route('legal.show', 'extended-agreement') }}" class="rt-link" target="_blank">Contrato Estendido</a>.</span>
            </label>
            @error('terms')<p class="text-[11px] font-medium text-[var(--color-danger)]">{{ $message }}</p>@enderror
            <div class="flex justify-end">
                <x-button variant="success" icon="arrow-right" :disabled="! $configured">Ir para o pagamento</x-button>
            </div>
        </form>
    </x-panel>
@endsection
