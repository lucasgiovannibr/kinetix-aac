@props(['type' => null, 'title' => null, 'icon' => null, 'error' => null, 'bag' => null])
{{--
    Props:
    type: success (padrão) | error | warning | info
    icon: nome do <x-icon>; com ícone o conteúdo fica ao lado dele
    error: nome do campo; mostra o erro de validação dele (e nada, se não houver). Vira type="error".
    bag: bolsa de erros nomeada ($errors->member); sem error, mostra o primeiro erro da bolsa.

    Mensagem de retorno / aviso.

    <x-alert>Salvo com sucesso.</x-alert>
    <x-alert type="error">{{ $message }}</x-alert>
    <x-alert type="warning" icon="file-warning" title="Atenção">Esta ação é permanente.</x-alert>
    <x-alert type="info" icon="info">Você pode editar a cada 30 dias.</x-alert>
    <x-alert error="shop" class="mb-3" />           (no lugar de @error('shop')<x-alert ...>{{ $message }}</x-alert>@enderror)
    <x-alert bag="member" class="mb-3" />           (primeiro erro de $errors->member)
--}}
@php
    $fromErrors = $error !== null || $bag !== null;
    $errorMessage = $fromErrors ? ($errors ?? new Illuminate\Support\ViewErrorBag)->getBag($bag ?? 'default')->first($error) : null;
    $type ??= $fromErrors ? 'error' : 'success';
@endphp
@if (! $fromErrors || $errorMessage)
<div role="{{ $type === 'error' ? 'alert' : 'status' }}"
    {{ $attributes->class(['rt-alert', 'rt-alert-'.$type, 'rt-alert-icon' => $icon]) }}>
    @if ($icon)<x-icon :name="$icon" :class="$title ? 'mt-0.5 w-4 h-4 shrink-0' : 'w-3.5 h-3.5 shrink-0'" />@endif
    @if ($icon || $title)
        <div class="min-w-0">
            @if ($title)<p class="rt-alert-title">{{ $title }}</p>@endif
            {{ $fromErrors ? $errorMessage : $slot }}
        </div>
    @else
        {{ $fromErrors ? $errorMessage : $slot }}
    @endif
</div>
@endif
