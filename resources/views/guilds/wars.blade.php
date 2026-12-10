@extends('layouts.app')

@section('title', 'Guerras — '.$guild->name)

@section('content')
    <x-panel :title="'Guerras — '.$guild->name" icon="swords">
        <x-status />
        @error('war')<x-alert type="error" class="mb-3">{{ $message }}</x-alert>@enderror
        <div class="mb-3 flex flex-wrap gap-2">
            <x-back-link :href="route('guilds.show', $guild->name)">Voltar para a Guilda</x-back-link>
            <x-button variant="secondary" size="sm" icon="trophy" :href="route('guild-wars')">Todas as Guerras</x-button>
        </div>

        @if ($canManage)
            <p class="mb-2 text-xs font-semibold">Convites recebidos</p>
            @forelse ($received as $w)
                <x-guild-war.invite :war="$w" :opponent="$w->name1">
                    <form method="POST" action="{{ route('guilds.wars.accept', [$guild->name, $w->id]) }}" data-confirm="Aceitar a guerra contra {{ $w->name1 }}? Ela começa agora e dura {{ $w->duration_days }} dias.">
                        @csrf
                        <x-button variant="success" size="sm" icon="check">Aceitar</x-button>
                    </form>
                    <form method="POST" action="{{ route('guilds.wars.decline', [$guild->name, $w->id]) }}" data-confirm="Recusar a guerra de {{ $w->name1 }}?">
                        @csrf
                        <x-button variant="danger" size="sm" icon="x">Recusar</x-button>
                    </form>
                </x-guild-war.invite>
            @empty
                <p class="mb-3 text-xs text-muted">Nenhum convite de guerra recebido.</p>
            @endforelse

            <p class="mb-2 mt-3 text-xs font-semibold">Convites enviados</p>
            @forelse ($sent as $w)
                <x-guild-war.invite :war="$w" :opponent="$w->name2">
                    <form method="POST" action="{{ route('guilds.wars.cancel', [$guild->name, $w->id]) }}" data-confirm="Cancelar o convite de guerra para {{ $w->name2 }}?">
                        @csrf
                        <x-button variant="secondary" size="sm" icon="x">Cancelar</x-button>
                    </form>
                </x-guild-war.invite>
            @empty
                <p class="mb-3 text-xs text-muted">Nenhum convite de guerra enviado.</p>
            @endforelse

            <x-card title="Declarar guerra" class="mt-3">
                <form method="POST" action="{{ route('guilds.wars.store', $guild->name) }}" class="space-y-3">
                    @csrf
                    <x-field name="enemy" label="Guilda inimiga" icon="shield" maxlength="29" required placeholder="Nome da guilda" />
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <x-field name="frags" type="number" label="Kills para vencer" :value="old('frags', 100)" :min="$fragsMin" :max="$fragsMax" required hint="Entre {{ $fragsMin }} e {{ $fragsMax }}." />
                        <x-field name="days" type="number" label="Duração (dias)" :value="old('days', 30)" :min="$daysMin" :max="$daysMax" required hint="Entre {{ $daysMin }} e {{ $daysMax }}." />
                    </div>
                    <p class="text-[11px] text-muted">A outra guilda tem {{ $inviteHours }} horas para aceitar. A guerra acaba quando um lado chega ao limite de kills ou quando o prazo termina; no jogo, ela vale para quem entrar depois de começar.</p>
                    <div class="flex justify-end"><x-button icon="swords">Declarar Guerra</x-button></div>
                </form>
            </x-card>
        @endif
    </x-panel>

    <x-panel title="Guerras Ativas" icon="zap">
        @error('surrender')<x-alert type="error" class="mb-3">{{ $message }}</x-alert>@enderror
        @error('password')<x-alert type="error" class="mb-3">{{ $message }}</x-alert>@enderror
        @forelse ($active as $w)
            <x-guild-war.card :war="$w" />
            @if ($canManage)
                <form method="POST" action="{{ route('guilds.wars.surrender', [$guild->name, $w->id]) }}" class="mb-3 flex flex-wrap items-center justify-end gap-2" data-confirm="Render-se? A outra guilda vence a guerra, independente do placar. Isso não pode ser desfeito.">
                    @csrf
                    <x-field name="password" :id="'surrender-password-'.$w->id" type="password" class="max-w-48" placeholder="Senha da conta" autocomplete="current-password" required />
                    <x-button variant="danger" size="sm" icon="flag">Render-se</x-button>
                </form>
            @endif
        @empty
            <p class="py-3 text-center text-xs text-muted">Nenhuma guerra ativa.</p>
        @endforelse
    </x-panel>

    <x-panel title="Histórico" icon="hourglass">
        @forelse ($history as $w)
            <x-guild-war.card :war="$w" />
        @empty
            <p class="py-3 text-center text-xs text-muted">Nenhuma guerra encerrada.</p>
        @endforelse
    </x-panel>
@endsection
