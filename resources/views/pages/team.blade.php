@extends('layouts.app')

@section('title', 'Equipe')

@php
    $staff = array_filter($groups, fn ($g) => $g['kind'] === 'staff');
    $tutors = array_filter($groups, fn ($g) => $g['kind'] === 'tutor');
@endphp

@section('content')
    <x-panel :title="'Equipe '.config('ot.name')" icon="users">
        <p class="text-xs">Conheça quem mantém o {{ config('ot.name') }} funcionando: atendendo reports, organizando eventos e ajudando jogadores todos os dias.</p>

        <div class="mt-3 grid grid-cols-2 sm:grid-cols-5 gap-2">
            @foreach ($groups as $g)
                <x-card compact class="text-center">
                    <p class="text-lg font-bold">{{ count($g['members']) ?: '—' }}</p>
                    <p class="text-[10px] text-[var(--text-muted)]">{{ $g['title'] }}</p>
                </x-card>
            @endforeach
        </div>
    </x-panel>

    @foreach (['Staff' => [$staff, 'Gamemasters, Community Managers e Administradores atendem todos os jogadores.'], 'Tutores' => [$tutors, 'Senior Tutors e Tutors ajudam os jogadores com dúvidas sobre o jogo.']] as $section => [$list, $intro])
        <x-panel :title="$section" :icon="$section === 'Staff' ? 'shield' : 'user-plus'">
            <p class="mb-3 text-xs">{{ $intro }}</p>
            @foreach ($list as $g)
                <div class="mb-3 last:mb-0">
                    <div class="flex items-baseline justify-between border-b border-[var(--box-inner-border)] pb-1">
                        <p class="text-xs font-bold">{{ $g['title'] }}</p>
                        <p class="text-[10px] text-[var(--text-muted)]">{{ count($g['members']) }} {{ count($g['members']) === 1 ? 'membro' : 'membros' }}</p>
                    </div>
                    @if ($g['members'])
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            @foreach ($g['members'] as $m)
                                <a href="{{ route('characters', ['name' => $m['name']]) }}" class="tm-chip">
                                    <span @class(['tm-dot', 'is-online' => $m['online']]) title="{{ $m['online'] ? 'Online' : 'Offline' }}"></span>{{ $m['name'] }}
                                </a>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-1.5 text-[11px] text-[var(--text-muted)]">Nenhum membro no momento.</p>
                    @endif
                </div>
            @endforeach
        </x-panel>
    @endforeach

    <p class="px-1 text-center text-[11px] italic text-[var(--text-muted)]">Desejamos a todos a melhor experiência de jogo. Atenciosamente, a equipe {{ config('ot.name') }}.</p>
@endsection
