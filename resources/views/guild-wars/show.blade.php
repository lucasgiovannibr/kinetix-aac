@extends('layouts.app')

@section('title', $war->name1.' vs '.$war->name2)

@php
    $total = max(1, $war->kills1 + $war->kills2);
@endphp

@section('content')
    <x-panel title="Estatísticas da Guerra" icon="swords">
        <x-back-link :href="route('guild-wars')" class="mb-3">Voltar para Guerras</x-back-link>
        @include('guild-wars._card', ['w' => $war])

        <div class="mt-3">
            <div class="flex justify-between text-[10px] font-semibold"><span>{{ $war->name1 }}</span><span>{{ $war->name2 }}</span></div>
            <div class="mt-1 flex h-3 overflow-hidden rounded border border-[var(--box-inner-border)]">
                <span class="bg-[#2a6db5]" style="width: {{ $war->kills1 + $war->kills2 ? round($war->kills1 / $total * 100) : 50 }}%"></span>
                <span class="flex-1 bg-[#a01818]"></span>
            </div>
        </div>
    </x-panel>

    @if ($topKillers->isNotEmpty())
        <x-panel title="Maiores Matadores" icon="award">
            <table class="chr-list">
                <thead><tr><th class="w-10">#</th><th>Personagem</th><th class="text-right">Kills</th></tr></thead>
                <tbody>
                    @foreach ($topKillers as $name => $count)
                        <tr><td>{{ $loop->iteration }}.</td><td><a href="{{ route('characters', ['name' => $name]) }}" class="rt-link">{{ $name }}</a></td><td class="text-right font-semibold">{{ $count }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </x-panel>
    @endif

    <x-panel :title="'Kills ('.$kills->count().')'" icon="skull">
        @if ($kills->isEmpty())
            <p class="py-3 text-center text-xs text-[var(--text-muted)]">Nenhuma kill nesta guerra.</p>
        @else
            <div class="overflow-x-auto">
                <table class="chr-list min-w-max">
                    <thead><tr><th>Hora</th><th>Matador</th><th>Vítima</th></tr></thead>
                    <tbody>
                        @foreach ($kills as $k)
                            <tr>
                                <td class="whitespace-nowrap text-[var(--text-muted)]">{{ \Illuminate\Support\Carbon::createFromTimestamp($k->time)->setTimezone(config('app.timezone'))->format('d/m/Y H:i:s') }}</td>
                                <td><a href="{{ route('characters', ['name' => $k->killer]) }}" class="rt-link">{{ $k->killer }}</a> <span class="text-[10px] text-[var(--text-muted)]">({{ (int) $k->killerguild === (int) $war->guild1 ? $war->name1 : $war->name2 }})</span></td>
                                <td><a href="{{ route('characters', ['name' => $k->target]) }}" class="rt-link">{{ $k->target }}</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-panel>
@endsection
