@props(['type' => 'success', 'title' => null, 'icon' => null])
{{--
    Props:
    type: success | error | warning | info
    icon: nome do <x-icon>; com ícone o conteúdo fica ao lado dele

    Mensagem de retorno / aviso.

    <x-alert>Salvo com sucesso.</x-alert>
    <x-alert type="error">{{ $message }}</x-alert>
    <x-alert type="warning" icon="file-warning" title="Atenção">Esta ação é permanente.</x-alert>
    <x-alert type="info" icon="info">Você pode editar a cada 30 dias.</x-alert>
--}}
<div role="{{ $type === 'error' ? 'alert' : 'status' }}"
    {{ $attributes->class(['rt-alert', 'rt-alert-'.$type, 'rt-alert-icon' => $icon]) }}>
    @if ($icon)<x-icon :name="$icon" :class="$title ? 'mt-0.5 w-4 h-4 shrink-0' : 'w-3.5 h-3.5 shrink-0'" />@endif
    @if ($icon || $title)
        <div class="min-w-0">
            @if ($title)<p class="rt-alert-title">{{ $title }}</p>@endif
            {{ $slot }}
        </div>
    @else
        {{ $slot }}
    @endif
</div>
