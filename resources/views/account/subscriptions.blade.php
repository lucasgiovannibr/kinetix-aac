@extends('layouts.app')

@section('title', 'Minhas Assinaturas')

@php
    $plan = $subscription ? \App\Support\Shop::subscription($subscription->product_id) : null;
    $fmt = fn ($d) => $d->setTimezone(config('app.timezone'))->locale('pt_BR')->translatedFormat('j \d\e M. \d\e Y');
@endphp

@section('content')
    <x-status />
    @error('shop')<x-alert type="error" class="mb-3">{{ $message }}</x-alert>@enderror

    <x-panel title="Minhas Assinaturas" icon="refresh">
        <a href="{{ route('account.manage') }}" class="rt-link mb-3 inline-flex items-center gap-1 text-[11px]"><x-icon name="chevron-left" class="w-3 h-3" />Voltar para Conta</a>

        <x-card class="mb-4 flex items-center gap-3">
            <x-icon name="crown" class="w-7 h-7 shrink-0 text-[#c8900f]" />
            <div>
                <p class="text-sm font-semibold">Tempo restante da conta</p>
                <p class="text-[11px] text-[var(--text-muted)]">
                    @if ($freePremium) VIP liberado para todos no servidor
                    @elseif ($vipEndsAt) {{ (int) ceil(now()->diffInDays($vipEndsAt)) }} dias de VIP (até {{ $fmt($vipEndsAt) }})
                    @else Sem tempo VIP ativo
                    @endif
                </p>
            </div>
        </x-card>

        @if ($subscription)
            <x-card>
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <p class="text-sm font-bold">{{ $plan['name'] ?? $subscription->product_id }}</p>
                        <p class="text-[11px] text-[var(--text-muted)]">{{ $plan ? $plan['days'].' dias de VIP por mês'.($plan['coins'] ? ' + '.number_format($plan['coins'], 0, ',', '.').' '.config('ot.shop.coins_name') : '') : '' }}</p>
                    </div>
                    @if ($plan)<span class="sh-price !mt-0">{{ \App\Support\Shop::money($plan['price']) }} / mês</span>@endif
                </div>
                <x-table variant="info" class="mt-3">
                    <tbody>
                        <tr><th>Situação</th><td class="font-semibold {{ $subscription->status === 'past_due' ? 'text-[var(--color-danger)]' : 'text-[var(--color-success)]' }}">{{ $subscription->status === 'past_due' ? 'Pagamento pendente' : 'Ativa' }}</td></tr>
                        @if ($subscription->current_period_end)
                            <tr><th>{{ $subscription->cancel_at_period_end ? 'Termina em' : 'Próxima cobrança' }}</th><td>{{ $fmt($subscription->current_period_end) }}</td></tr>
                        @endif
                        <tr><th>Renovação automática</th><td>{{ $subscription->cancel_at_period_end ? 'Cancelada' : 'Ligada' }}</td></tr>
                    </tbody>
                </x-table>
                @unless ($subscription->cancel_at_period_end)
                    <form method="POST" action="{{ route('shop.subscriptions.cancel') }}" class="mt-3 flex justify-center" onsubmit="return confirm('Cancelar a renovação da assinatura? O VIP continua até o fim do período já pago.')">
                        @csrf
                        <x-button variant="danger" size="sm">Cancelar renovação</x-button>
                    </form>
                @endunless
            </x-card>
        @else
            <div class="py-6 text-center">
                <x-icon name="refresh" class="mx-auto mb-2 w-10 h-10 text-[var(--text-muted)]" />
                <p class="mb-3 text-xs text-[var(--text-muted)]">Você não tem nenhuma assinatura ativa.</p>
                <x-button size="sm" :href="route('shop.subscriptions')">Ver planos</x-button>
            </div>
        @endif
    </x-panel>
@endsection
