{{--
    Área dos toasts (avisos rápidos no canto da tela, que somem sozinhos). Já está nos layouts
    (app e admin): não inclua em views.

    Do controller: ->with('toast', 'Lance registrado.')
                   ->with('toast', ['message' => 'Código inválido.', 'type' => 'error'])
    No JS:         toast('Copiado!') / toast('Falhou.', { type: 'error', duration: 6000 })
    type: success (padrão) | error | warning | info. Para retorno que precisa ficar na página,
    continue usando ->with('status') + <x-status />.
--}}
@php
    $flash = session('toast');
    $flash = is_string($flash) ? ['message' => $flash] : $flash;
    $icons = ['success' => 'circle-check', 'error' => 'circle-x', 'warning' => 'triangle-alert', 'info' => 'info'];
@endphp
<div class="rt-toasts" data-toasts aria-live="polite" aria-atomic="false"
    @if (! empty($flash['message'])) data-toast-flash="{{ json_encode(['message' => $flash['message'], 'type' => $flash['type'] ?? 'success']) }}" @endif>
    @foreach ($icons as $type => $icon)
        <template data-toast-icon="{{ $type }}"><x-icon :name="$icon" class="w-4 h-4" /></template>
    @endforeach
    <template data-toast-close><x-icon name="x" class="w-3.5 h-3.5" /></template>
</div>
