@extends('layouts.app')

@section('title', 'Confirmar Lance')

@php
    $n = fn ($v) => number_format((int) $v, 0, ',', '.');
    $a = $auction;
    $tooLow = $amount < $minimum;
    $short = $reserve > $balance;
@endphp

@section('content')
    <x-panel title="Confirmar Lance" icon="gavel">
        <x-back-link :href="route('bazaar')" class="mb-3">Voltar aos Leilões</x-back-link>

        @if ($errors->any())
            <x-alert type="error" class="mb-3">{{ $errors->first() }}</x-alert>
        @endif

        <x-table variant="info" class="mb-3">
            <tbody>
                <tr><th>Personagem</th><td><strong>{{ $a->name }}</strong> <span class="text-muted">— Nível {{ $a->level }}, {{ $a->vocation_name }}</span></td></tr>
                <tr><th>Fim do Leilão</th><td>{{ $a->end->translatedFormat('d \d\e M. \d\e Y, H:i') }} ({{ \App\Support\Bazaar::remaining($a->end) }})</td></tr>
                <tr><th>{{ $a->current_bid > 0 ? 'Lance Atual' : 'Lance Mínimo' }}</th><td><x-coin class="mr-1" />{{ $n($a->bid_value) }}</td></tr>
                @if ($isLeader)
                    <tr><th>Seu limite atual</th><td><x-coin class="mr-1" />{{ $n($a->bid_limit) }} <x-badge variant="success" soft>Você está vencendo</x-badge></td></tr>
                @endif
                @if ($open && ! $isOwner)
                    <tr><th>{{ $isLeader ? 'Novo limite mínimo' : 'Seu lance mínimo' }}</th><td><x-coin class="mr-1" />{{ $n($minimum) }}</td></tr>
                    <tr><th>Seu limite de lance</th><td><strong><x-coin class="mr-1" />{{ $n($amount) }}</strong></td></tr>
                    <tr><th>Reserva agora</th><td><x-coin class="mr-1" />{{ $n($reserve) }} <span class="text-muted">(10% do limite, mínimo {{ config('ot.bazaar.reserve_minimum') }})</span></td></tr>
                    <tr><th>Seus Coins transferíveis</th><td><x-coin class="mr-1" />{{ $n($balance) }} → {{ $n(max(0, $balance - $reserve)) }}</td></tr>
                @endif
            </tbody>
        </x-table>

        @if ($isOwner)
            <x-alert type="error">Você não pode dar lances no seu próprio leilão.</x-alert>
        @elseif (! $open)
            <x-alert type="warning">Este leilão não está recebendo lances.</x-alert>
        @else
            <x-alert type="info" icon="info" class="mb-3 text-[11px]">
                Você só paga o necessário para ficar na frente, até o seu limite. Se vencer, o valor é cobrado dos seus Coins transferíveis quando o leilão terminar (a reserva entra no pagamento). Sem saldo, você tem 7 dias para pagar ou perde a reserva.
                <strong>Lances não podem ser cancelados.</strong>
            </x-alert>

            @if ($tooLow)
                <x-alert type="error" class="mb-3">Seu lance foi muito baixo. O mínimo é {{ $n($minimum) }} coins.</x-alert>
            @elseif ($short)
                <x-alert type="error" class="mb-3">Você não tem Coins transferíveis suficientes para a reserva deste lance.</x-alert>
            @endif

            <div class="flex flex-wrap items-end justify-center gap-3">
                <form method="GET" action="{{ route('bazaar.bid', $a->id) }}" class="flex items-end gap-2">
                    <x-input name="amount" type="number" min="1" :value="$amount" aria-label="Seu limite de lance" class="w-32" />
                    <x-button variant="secondary" size="sm">Alterar valor</x-button>
                </form>
                @unless ($tooLow || $short)
                    <form method="POST" action="{{ route('bazaar.bid.store', $a->id) }}">
                        @csrf
                        <input type="hidden" name="amount" value="{{ $amount }}">
                        <x-button size="sm" icon="gavel">Confirmar lance de {{ $n($amount) }} coins</x-button>
                    </form>
                @endunless
            </div>
        @endif
    </x-panel>
@endsection
