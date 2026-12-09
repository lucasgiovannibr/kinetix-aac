@extends('layouts.app')

@section('title', 'Assinaturas')

@php
    $active = $current?->isActive();
    $plan = $current ? \App\Support\Shop::subscription($current->product_id) : null;
@endphp

@section('content')
    <x-status />
    @error('shop')<x-alert type="error" class="mb-3">{{ $message }}</x-alert>@enderror

    <x-panel title="Assinaturas" icon="refresh">
        <x-slot:actions><x-button size="sm" :href="route('shop')">Voltar para a Loja</x-button></x-slot:actions>
        @include('shop._notconfigured')
        <p class="mb-3 text-xs">Com uma assinatura, o VIP é renovado sozinho todo mês. Você pode cancelar quando quiser e os benefícios continuam até o fim do mês já pago.</p>

        @if ($active)
            <x-card class="mb-3">
                <p class="text-xs font-bold">Sua assinatura: {{ $plan['name'] ?? $current->product_id }}</p>
                <p class="mt-1 text-[11px]">
                    Situação: <strong>{{ $current->status === 'past_due' ? 'Pagamento pendente' : 'Ativa' }}</strong>
                    @if ($current->current_period_end) · {{ $current->cancel_at_period_end ? 'Termina em' : 'Próxima cobrança em' }} {{ $current->current_period_end->setTimezone(config('app.timezone'))->format('d/m/Y') }}@endif
                </p>
                @if ($current->cancel_at_period_end)
                    <p class="mt-1 text-[11px] text-[var(--text-muted)]">A renovação foi cancelada.</p>
                @else
                    <form method="POST" action="{{ route('shop.subscriptions.cancel') }}" class="mt-2" onsubmit="return confirm('Cancelar a renovação da assinatura?')">
                        @csrf
                        <x-button variant="danger" size="sm">Cancelar renovação</x-button>
                    </form>
                @endif
            </x-card>
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
            @foreach (config('ot.shop.subscriptions') as $p)
                <div class="sh-card !cursor-default">
                    <x-icon name="crown" class="w-7 h-7 mx-auto text-[#c8900f]" />
                    <span class="mt-1 block text-sm font-bold">{{ $p['name'] }}</span>
                    <span class="block text-[10px] text-[var(--text-muted)]">{{ $p['days'] }} dias de VIP por mês{{ ! empty($p['coins']) ? ' + '.number_format($p['coins'], 0, ',', '.').' '.config('ot.shop.coins_name') : '' }}</span>
                    <span class="sh-price">{{ \App\Support\Shop::money($p['price']) }} / mês</span>
                    @if ($active)
                        <span class="mt-2 block text-[10px] text-[var(--text-muted)]">Você já tem uma assinatura ativa.</span>
                    @else
                        <x-button variant="success" size="sm" :href="route('shop.review', $p['id'])" class="mt-2">Assinar</x-button>
                    @endif
                </div>
            @endforeach
        </div>
    </x-panel>
@endsection
