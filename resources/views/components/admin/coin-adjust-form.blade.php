@props(['account' => null, 'threshold' => null])
{{--
    Formulário de ajuste manual de coins (POST admin.coins.adjust). Com uma conta, o campo Conta some.
    Sem conta, ao sair do campo Conta o saldo dela aparece embaixo (admin.coins.lookup), para conferir antes de aplicar.
    Só para quem tem a permissão coins.manage.

    Props:
    account: App\Models\Canary\Account já escolhida (opcional)
    threshold: a partir de quantas coins o ajuste vira pedido de aprovação (padrão: ot.admin.coins_approval_threshold; 0 = nunca)

    <x-admin.coin-adjust-form />
    <x-admin.coin-adjust-form :account="$account" />
--}}
@php
    $threshold ??= (int) config('ot.admin.coins_approval_threshold');
    $thresholdLabel = App\Support\DisplayNumber::format($threshold);
@endphp
<form method="POST" action="{{ route('admin.coins.adjust') }}" {{ $attributes->class('space-y-3') }}
    data-confirm="{{ $threshold > 0 ? "Confirmar o ajuste de coins? Abaixo de {$thresholdLabel} ele vale na hora; a partir disso vira um pedido que outra pessoa da equipe precisa aprovar." : 'Confirmar o ajuste de coins? Ele vale na hora e fica no log de auditoria.' }}">
    @csrf
    @if ($account)
        <input type="hidden" name="account" value="{{ $account->id }}">
    @else
        <x-field name="account" label="Conta" icon="user" maxlength="255" mark="required" required hint="Número, nome ou e-mail exatos da conta."
            data-coin-lookup="{{ route('admin.coins.lookup') }}" data-coin-lookup-target="#coin-lookup-result" autocomplete="off" />
        <p id="coin-lookup-result" class="-mt-2 text-[11px]" aria-live="polite" hidden></p>
    @endif
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
        <x-form-select name="operation" label="Operação" :options="['add' => 'Dar coins', 'remove' => 'Tirar coins']" selected="add" />
        <x-field name="amount" type="number" label="Quantidade" min="1" max="1000000" mark="required" required
            :hint="$threshold > 0 ? 'A partir de '.$thresholdLabel.', outra pessoa aprova.' : null" />
    </div>
    <x-form-select name="column" label="Tipo de coin" :options="['coins_transferable' => 'Transferíveis', 'coins' => 'Não transferíveis']" selected="coins_transferable" />
    <x-field name="reason" label="Motivo" maxlength="200" mark="required" required hint="Fica no extrato de coins da conta e no log de auditoria." />
    <x-button variant="success" icon="coins" block>Aplicar ajuste</x-button>
</form>
