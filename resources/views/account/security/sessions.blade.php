@extends('layouts.app')

@section('title', 'Sessões Ativas')

@section('content')
    <x-status />

    <x-panel title="Sessões Ativas" icon="shield-check">
        <x-back-link :href="route('account.manage')" class="mb-3">Voltar para Gerenciar Conta</x-back-link>

        <x-card class="mb-3 text-[11px]">Estes são os navegadores conectados à sua conta no site. Se não reconhecer algum, encerre a sessão e troque sua senha.</x-card>

        <div class="space-y-2">
            @foreach ($sessions as $s)
                <div class="mng-row">
                    <span class="grid size-8 shrink-0 place-items-center rounded-full border border-[var(--box-inner-border)] bg-[#f4ecd8]"><x-icon :name="$s->mobile ? 'zap' : 'eye'" class="w-3.5 h-3.5" /></span>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-semibold">{{ $s->agent }} @if ($s->current)<span class="ml-1 rounded bg-[var(--color-success)] px-1.5 py-px text-[9px] font-bold text-white">ESTA SESSÃO</span>@endif</p>
                        <p class="text-[10px] text-[var(--text-muted)]">IP {{ $s->ip ?? '—' }} · Última atividade {{ $s->last->locale('pt_BR')->diffForHumans() }}</p>
                    </div>
                    @unless ($s->current)
                        <form method="POST" action="{{ route('account.sessions.destroy', $s->id) }}">@csrf @method('DELETE')
                            <x-button variant="danger" size="sm">Encerrar</x-button>
                        </form>
                    @endunless
                </div>
            @endforeach
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-[var(--box-inner-border)] pt-3">
            <p class="text-[10px] text-[var(--text-muted)]">Client do jogo: <strong>{{ $clientSessions }}</strong> {{ $clientSessions === 1 ? 'login ativo' : 'logins ativos' }}. Encerrar as outras sessões também desconecta o client na próxima entrada.</p>
            <form method="POST" action="{{ route('account.sessions.others') }}" onsubmit="return confirm('Encerrar todas as outras sessões?')">@csrf @method('DELETE')
                <x-button variant="danger" size="sm" :disabled="$sessions->count() < 2 && ! $clientSessions">Encerrar todas as outras</x-button>
            </form>
        </div>
    </x-panel>
@endsection
