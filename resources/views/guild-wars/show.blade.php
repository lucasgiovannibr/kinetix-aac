@extends('layouts.app')

@section('title', $war->name1.' vs '.$war->name2)

@section('content')
    <x-panel title="Detalhes da Guerra" icon="swords">
        <x-slot:actions>
            <a href="{{ route('guild-wars') }}" class="inline-flex items-center gap-1 text-[11px] uppercase tracking-wider text-on-dark hover:underline"><x-icon name="arrow-left" class="w-3 h-3" />Voltar</a>
        </x-slot:actions>

        <x-guild-war.card :war="$war" :details="false" />

        <section class="gw-log mt-3">
            <header class="gw-log-head"><x-icon name="skull" class="w-4 h-4" />Registro de Mortes ({{ $kills->count() }})</header>
            @if ($kills->isEmpty())
                <x-empty compact>Nenhuma morte nesta guerra.</x-empty>
            @else
                <ul class="px-3 py-1">
                    @foreach ($kills as $k)
                        <li class="flex flex-wrap items-center justify-between gap-2 border-b border-line py-1.5 text-[11px] last:border-b-0">
                            <span>
                                <x-character.link :name="$k->killer" class="font-semibold" />
                                matou
                                <x-character.link :name="$k->target" class="font-semibold" />
                            </span>
                            <span class="whitespace-nowrap">{{ $k->when }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </x-panel>
@endsection
