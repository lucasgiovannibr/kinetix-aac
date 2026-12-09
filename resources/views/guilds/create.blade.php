@extends('layouts.app')

@section('title', 'Criar Guilda')

@section('content')
    <x-panel title="Criar Guilda" icon="shield">
        <a href="{{ route('guilds') }}" class="rt-link mb-3 inline-flex items-center gap-1 text-[11px]"><x-icon name="chevron-left" class="w-3 h-3" />Voltar para Guildas</a>

        <x-card as="form" method="POST" action="{{ route('guilds.store') }}" class="space-y-4">
            @csrf
            <x-field name="name" label="Nome da Guilda" icon="shield" maxlength="29" autocomplete="off" required autofocus
                     hint="Deve começar com uma letra e ter só letras, números e espaços." />

            <div>
                <label class="rt-label">Mundo</label>
                <input class="rt-input !bg-[#e6dcc4]" value="{{ config('ot.client.world_name') }}" disabled>
            </div>

            <div>
                <label for="leader" class="rt-label">Líder</label>
                @if ($characters->isEmpty())
                    <x-alert type="error" icon="file-warning">Você não tem personagens disponíveis. O líder não pode estar em outra guilda.</x-alert>
                @else
                    <select id="leader" name="leader" class="rt-input" required>
                        @foreach ($characters as $c)<option value="{{ $c->id }}" @selected((int) old('leader') === $c->id)>{{ $c->name }} (level {{ $c->level }})</option>@endforeach
                    </select>
                @endif
                @error('leader')<p class="mt-1 text-[11px] font-medium text-[var(--color-danger)]">{{ $message }}</p>@enderror
            </div>

            <x-field name="password" label="Senha da Conta" type="password" icon="lock" autocomplete="current-password" required hint="A senha é necessária para criar a guilda." />

            <x-button size="lg" block :disabled="$characters->isEmpty()">Criar Guilda</x-button>
        </x-card>

        <div class="mt-3 text-[11px]">
            <p class="font-semibold">Regras:</p>
            <ul class="list-disc pl-5 space-y-0.5">
                <li>O líder não pode ser membro de outra guilda.</li>
                <li>O líder precisa ter pelo menos level {{ config('ot.guilds.min_level', 8) }}.</li>
                <li>O líder precisa estar fora do jogo; a guilda aparece no jogo no próximo login.</li>
            </ul>
        </div>
    </x-panel>
@endsection
