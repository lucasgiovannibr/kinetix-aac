@extends('layouts.app')

@section('title', 'Usar Game Code')

@section('content')
    <x-status />

    <x-panel title="Usar Game Code" icon="ticket">
        <a href="{{ route('account.manage') }}" class="rt-link mb-3 inline-flex items-center gap-1 text-[11px]"><x-icon name="chevron-left" class="w-3 h-3" />Voltar para Conta</a>
        <p class="mb-3 text-xs">Digite o código para resgatar dias de VIP ou {{ config('ot.shop.coins_name') }}. O prêmio vai para esta conta e o código não pode ser usado de novo.</p>

        <form method="POST" action="{{ route('account.game-code') }}">
            @csrf
            <table class="dl-table">
                <tbody>
                    <tr>
                        <th><label for="code" class="inline-flex items-center gap-1"><x-icon name="ticket" class="w-3 h-3" />Game Code:</label></th>
                        <td>
                            <input id="code" name="code" value="{{ old('code') }}" required maxlength="40" autocomplete="off" autofocus class="rt-input py-1 max-w-xs font-mono uppercase tracking-wider" placeholder="XXXX-XXXX-XXXX">
                            @error('code')<p class="mt-1 text-[11px] font-medium text-[var(--color-danger)]">{{ $message }}</p>@enderror
                        </td>
                    </tr>
                </tbody>
            </table>
            <div class="mt-3 flex justify-center gap-2">
                <x-button icon="sparkles">Resgatar Código</x-button>
                <x-button variant="secondary" :href="route('account.manage')">Voltar</x-button>
            </div>
        </form>
        <p class="mt-3 text-[10px] text-[var(--text-muted)]">Dias de VIP só são creditados com todos os personagens da conta fora do jogo. Se você estiver online, o crédito acontece sozinho logo depois que sair.</p>
    </x-panel>

    @if ($history->isNotEmpty())
        <x-panel title="Códigos Resgatados" icon="hourglass">
            <div class="overflow-x-auto">
                <table class="chr-list min-w-max">
                    <thead><tr><th>Código</th><th>Prêmio</th><th>Data</th></tr></thead>
                    <tbody>
                        @foreach ($history as $h)
                            <tr>
                                <td class="font-mono">{{ $h->code }}</td>
                                <td>{{ (new \App\Models\GameCode(['coins' => $h->coins, 'vip_days' => $h->vip_days]))->describe() }}</td>
                                <td>{{ \Illuminate\Support\Carbon::parse($h->created_at)->setTimezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-panel>
    @endif
@endsection
