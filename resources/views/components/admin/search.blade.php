@props(['action', 'value' => '', 'placeholder' => 'Buscar', 'keep' => []])
{{--
    Busca compacta para o cabeçalho de um <x-admin.card> (slot actions). Mantém os outros filtros da URL.

    Props:
    action: link da lista
    value: termo atual
    placeholder: exemplo do que buscar
    keep: outros filtros a manter [nome => valor] (vazios são ignorados)

    <x-admin.search :action="route('admin.payments')" :value="$search" placeholder="Pedido, conta ou e-mail" :keep="['status' => $status]" />
--}}
<form method="GET" action="{{ $action }}" role="search" {{ $attributes->class('flex items-center gap-1.5') }}>
    @foreach ($keep as $name => $kept)
        @if ($kept !== null && $kept !== '')<input type="hidden" name="{{ $name }}" value="{{ $kept }}">@endif
    @endforeach
    <x-input type="search" name="search" :value="$value" maxlength="60" :placeholder="$placeholder" aria-label="{{ $placeholder }}" class="w-56 max-w-full" />
    <x-button size="sm" icon="search" aria-label="Buscar" class="h-[30px]" />
</form>
