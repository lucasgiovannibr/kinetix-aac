@extends('layouts.app')

@section('title', 'Usar Game Code')

@section('content')
    <x-panel title="Usar Game Code" icon="gift">
        <x-status />
        <x-back-link :href="route('account')" class="mb-3">Voltar para Conta</x-back-link>
        <x-alert type="info" class="mb-3">Resgate um código de jogo por dias VIP ou {{ config('ot.shop.coins_name') }}. O prêmio vai para esta conta e o código não pode ser usado de novo.</x-alert>

        <form method="POST" action="{{ route('account.game-code') }}" data-require-filled>
            @csrf
            <x-table variant="info">
                <tbody>
                    <tr>
                        <th><label for="code" class="inline-flex items-center gap-1"><x-icon name="gift" class="w-3 h-3" />Digite o Game Code</label></th>
                        <td>
                            <x-field name="code" required maxlength="40" autocomplete="off" autofocus class="max-w-xs font-mono uppercase tracking-[.2em]" placeholder="DIGITE SEU CÓDIGO AQUI" />
                        </td>
                    </tr>
                </tbody>
            </x-table>
            <p class="mt-2 text-[10px] text-muted">Dias de VIP só são creditados com todos os personagens da conta fora do jogo. Se você estiver online, o crédito acontece sozinho logo depois que sair.</p>
            <div class="mt-3 flex gap-2 border-t border-line pt-3">
                <x-button size="sm" variant="secondary" :href="route('account')">Cancelar</x-button>
                <x-button size="sm" icon="gift" disabled>Resgatar Código</x-button>
            </div>
        </form>
    </x-panel>

    @if ($history->isNotEmpty())
        <x-panel title="Códigos Resgatados" icon="hourglass">
            <x-table scroll class="min-w-max">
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
                </x-table>
        </x-panel>
    @endif
@endsection
