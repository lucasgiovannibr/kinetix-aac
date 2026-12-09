@extends('layouts.app')

@section('title', 'Verificação em Duas Etapas')

@section('content')
    <x-panel title="Verificação em Duas Etapas" icon="shield-check">
        <x-status />
        <form method="POST" action="{{ url('/login/2fa') }}" class="text-center">
            @csrf
            <x-icon :name="$method === 'app' ? 'lock' : 'mail'" class="mx-auto mb-2 w-9 h-9 text-[#c8a24a]" />
            <p class="mx-auto mb-3 max-w-md text-xs">
                @if ($method === 'app') Digite o código de 6 dígitos do seu aplicativo autenticador.
                @else Enviamos um código de 6 dígitos para <strong>{{ $email }}</strong>. Ele vale por 10 minutos.
                @endif
            </p>
            <input name="code" required inputmode="numeric" maxlength="6" autocomplete="one-time-code" autofocus class="tf-box !w-40 tracking-[.3em]" placeholder="000000">
            @error('code')<p class="mt-1 text-[11px] font-medium text-[var(--color-danger)]">{{ $message }}</p>@enderror
            <div class="mt-4 flex justify-center gap-2">
                <x-button variant="secondary" :href="route('login')">Cancelar</x-button>
                @if ($method === 'email')<x-button variant="secondary" name="resend" value="1" formnovalidate>Reenviar</x-button>@endif
                <x-button>Entrar</x-button>
            </div>
            <p class="mt-4 text-[11px] text-[var(--text-muted)]">Perdeu o acesso? Use a sua <a href="{{ route('password.request') }}" class="rt-link">Recovery Key</a> para trocar a senha e remover a verificação.</p>
        </form>
    </x-panel>
@endsection
