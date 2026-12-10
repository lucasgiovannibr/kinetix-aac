@extends('layouts.app')

@section('title', 'Senha Temporária')

@section('content')
    <x-panel title="Senha Temporária" icon="hourglass">
        <x-status />
        <x-back-link :href="route('account.manage')" class="mb-3">Voltar para Gerenciar Conta</x-back-link>

        <x-card class="mb-4 text-[11px] leading-relaxed">
            Gere uma senha que funciona <strong>só no client do jogo</strong> e expira sozinha. Use-a para entrar em um computador que não é seu sem expor a senha da conta.
            Ela não dá acesso ao site, então ninguém consegue trocar seu e-mail ou senha com ela.
        </x-card>

        @if (session('temp_plain'))
            <div class="mb-4 rounded border-2 border-dashed border-success bg-success-soft p-3 text-center">
                <p class="text-[10px] font-semibold uppercase text-muted">Sua senha temporária</p>
                <p class="my-1 select-all font-mono text-lg font-bold tracking-widest">{{ session('temp_plain') }}</p>
                <x-button size="sm" type="button" icon="copy" :data-copy-text="session('temp_plain')">Copiar</x-button>
            </div>
        @endif

        @if ($temp && $temp->isActive())
            <div class="mng-row mb-4">
                <x-icon name="hourglass" class="w-4 h-4 shrink-0 text-success" />
                <div class="flex-1">
                    <p class="text-xs font-semibold">Senha temporária ativa</p>
                    <p class="text-[10px] text-muted">Expira <x-date :value="$temp->expires_at" format="relative" /> (<x-date :value="$temp->expires_at" />).
                        {{ $temp->last_used_at ? 'Último uso: '.$temp->last_used_at->format('d/m/Y H:i').'.' : 'Ainda não usada.' }}</p>
                </div>
                <form method="POST" action="{{ route('account.temp-password.revoke') }}">@csrf @method('DELETE')
                    <x-button variant="danger" size="sm">Cancelar</x-button>
                </form>
            </div>
        @endif

        <form method="POST" action="{{ route('account.temp-password.issue') }}" class="flex flex-wrap items-end justify-center gap-3">
            @csrf
            <x-form-select name="hours" label="Validade" class="w-40">
                @foreach ($hours as $h)<option value="{{ $h }}" @selected($h === 24)>{{ $h }} {{ $h === 1 ? 'hora' : 'horas' }}</option>@endforeach
            </x-form-select>
            <x-button size="lg" icon="key-round">{{ $temp && $temp->isActive() ? 'Gerar nova senha' : 'Gerar senha temporária' }}</x-button>
        </form>
        @if ($temp && $temp->isActive())<p class="mt-2 text-center text-[10px] text-muted">Gerar uma nova senha invalida a atual.</p>@endif
    </x-panel>
@endsection
