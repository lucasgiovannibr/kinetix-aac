@extends('layouts.app')

@section('title', 'Criar Novo Personagem')

@php
    $pvpSlug = \Illuminate\Support\Str::slug($world['pvp']);
@endphp

@section('content')
    <x-panel title="Criar Novo Personagem" icon="user">
        <a href="{{ route('account') }}" class="rt-link mb-3 inline-flex items-center gap-1 text-[11px]"><x-icon name="chevron-left" class="w-3 h-3" />Voltar para Minha Conta</a>

        @if ($limitReached)
            <x-card class="text-xs">Você já tem {{ $count }} de {{ $max }} personagens permitidos nesta conta. Exclua um personagem para criar outro.</x-card>
        @else
            <form method="POST" action="{{ route('account.characters.store') }}" class="space-y-3">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="name" class="rt-label"><span class="flex items-center gap-1"><x-icon name="user" class="w-3 h-3" />Nome do Personagem</span></label>
                        <input id="name" name="name" value="{{ old('name') }}" maxlength="29" autocomplete="off" required autofocus class="rt-input" placeholder="Ex: Knight Hero">
                        @error('name')<p class="mt-1 text-[11px] font-medium text-[var(--color-danger)]">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="sex" class="rt-label"><span class="flex items-center gap-1"><x-icon name="users" class="w-3 h-3" />Sexo</span></label>
                        <select id="sex" name="sex" class="rt-input">
                            <option value="male" @selected(old('sex', 'male') === 'male')>Masculino</option>
                            <option value="female" @selected(old('sex') === 'female')>Feminino</option>
                        </select>
                        @error('sex')<p class="mt-1 text-[11px] font-medium text-[var(--color-danger)]">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div>
                    <span class="rt-label"><span class="flex items-center gap-1"><x-icon name="book-open" class="w-3 h-3" />Mundo</span></span>
                    <div class="mb-2 flex flex-wrap gap-2">
                        <x-select class="w-auto" disabled title="O servidor tem um único mundo"><option>{{ $world['pvp'] }}</option></x-select>
                    </div>
                    <div class="rt-input flex items-center gap-2 !bg-[#f4ecd8]">
                        <x-icon name="shield-check" class="w-3.5 h-3.5 text-[var(--color-success)]" />
                        <span class="font-semibold">{{ $world['name'] }}</span>
                        <span class="text-[10px] text-[var(--text-muted)]">({{ number_format($world['online'], 0, ',', '.') }} online)</span>
                    </div>
                </div>

                <x-card class="text-[11px]">
                    <p class="mb-1.5 flex items-center gap-1 font-semibold"><x-icon name="book-open" class="w-3 h-3" />{{ $world['name'] }}</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-1">
                        <p class="flex justify-between gap-2"><span class="text-[var(--text-muted)]">Jogadores Online:</span><span class="flex items-center gap-1"><x-icon name="users" class="w-3 h-3" />{{ number_format($world['online'], 0, ',', '.') }}</span></p>
                        <p class="flex justify-between gap-2"><span class="text-[var(--text-muted)]">Tipo de PvP:</span><span class="wd-pvp wd-pvp-{{ $pvpSlug }} !mr-0">{{ $world['pvp'] }}</span></p>
                        <p class="flex justify-between gap-2"><span class="text-[var(--text-muted)]">Localização:</span><span>{{ $world['location'] }}</span></p>
                        <p class="flex justify-between gap-2"><span class="text-[var(--text-muted)]">Status:</span>{!! $world['up'] ? '<span class="font-semibold text-[var(--color-success)]">Online</span>' : '<span class="font-semibold text-[var(--color-danger)]">Offline</span>' !!}</p>
                        @if ($world['created'])<p class="flex justify-between gap-2"><span class="text-[var(--text-muted)]">Data de Criação:</span><span class="flex items-center gap-1"><x-icon name="calendar" class="w-3 h-3" />{{ $world['created']->translatedFormat('M. \d\e Y') }}</span></p>@endif
                    </div>
                </x-card>

                <p class="text-[10px] text-[var(--text-muted)]">Nome de 2 a 29 letras, até 3 palavras, cada uma começando com maiúscula. O personagem começa sem vocação; você escolhe a vocação dentro do jogo. Personagens nesta conta: {{ $count }} / {{ $max }}.</p>

                <div class="grid grid-cols-2 gap-3 border-t border-[var(--box-inner-border)] pt-3">
                    <x-button variant="secondary" size="lg" block :href="route('account')">Cancelar</x-button>
                    <x-button size="lg" block>Criar Personagem</x-button>
                </div>
            </form>
        @endif
    </x-panel>
@endsection
