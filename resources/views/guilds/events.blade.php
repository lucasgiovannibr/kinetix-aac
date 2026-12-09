@extends('layouts.app')

@section('title', 'Registro — '.$guild->name)

@section('content')
    <x-panel :title="'Registro — '.$guild->name" icon="scroll-text">
        <div class="mb-3">
            <x-back-link :href="route('guilds.show', $guild->name)">Voltar para a Guilda</x-back-link>
        </div>
        <p class="mb-3 text-xs text-muted">O que foi feito na guilda pelo site. Só membros veem este registro. Fins de guerra por kills ou por tempo acontecem no jogo e aparecem na página de Guerras.</p>

        @if ($events->isEmpty())
            <x-alert type="info">Nada registrado ainda.</x-alert>
        @else
            <x-table>
                <thead><tr><th class="w-32">Data</th><th>Evento</th></tr></thead>
                <tbody>
                    @foreach ($events as $event)
                        <tr>
                            <td class="whitespace-nowrap text-muted">{{ $event->created_at->format('d/m/Y H:i') }}</td>
                            <td><span class="inline-flex items-start gap-1.5"><x-icon :name="$event->icon()" class="mt-0.5 h-3.5 w-3.5 shrink-0" />{{ $event->text() }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
            <x-pagination :paginator="$events" label="eventos" />
        @endif
    </x-panel>
@endsection
