{{-- Mensagem de sucesso que o controller manda com ->with('status', '...') --}}
@if (session('status'))
    <x-alert class="mb-3">{{ session('status') }}</x-alert>
@endif
