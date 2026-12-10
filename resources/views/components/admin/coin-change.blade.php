@props(['amount', 'type' => null])
{{--
    Props:
    amount: quantidade com sinal (positivo = dar, negativo = tirar)
    type: tipo de coin escrito depois do número (ex.: "Transferíveis"; opcional)

    Mudança de saldo de coins: "+1.500 transferíveis" em verde ou "−300 coins" em vermelho.

    <x-admin.coin-change :amount="$approval->amount" :type="$approval->coinTypeLabel()" />
    <x-admin.coin-change :amount="-300" />
--}}
<span {{ $attributes->class(['whitespace-nowrap font-semibold', 'text-success' => $amount > 0, 'text-danger' => $amount < 0]) }}>{{ $amount > 0 ? '+' : '−' }}<x-number :value="abs($amount)" />@if ($type) <span class="font-normal text-muted">{{ mb_strtolower($type) }}</span>@endif</span>
