@extends('layouts.admin')

@section('title', 'Agenda')

@php
    $local = fn ($date) => $date?->format('Y-m-d\TH:i');
    $stateBadges = ['active' => ['Agora', 'success'], 'scheduled' => ['Marcado', 'info']];
    $durations = ['30 min' => 1 / 48, '1 hora' => 1 / 24, '2 horas' => 1 / 12, '1 dia' => 1, '2 dias' => 2, '7 dias' => 7];
@endphp

@section('header')
    <x-admin.page-header title="Agenda" :crumbs="['Conteúdo' => null]"
        description="Eventos e manutenções com dia e hora marcados. Aparecem no calendário do site e do client do jogo, e o aviso no topo do site entra e sai sozinho.">
        <x-slot:actions>
            <x-button variant="secondary" size="sm" icon="calendar-days" :href="route('events')">Ver calendário</x-button>
        </x-slot:actions>
    </x-admin.page-header>
@endsection

@section('content')
    <x-alert type="info">A agenda só avisa os jogadores. Ligar o evento ou parar o servidor continua sendo feito no Canary.</x-alert>

    <x-admin.card :title="$editing ? 'Editar' : 'Marcar na agenda'" :icon="$editing ? 'pencil' : 'calendar-plus'">
        <form method="POST" action="{{ $editing ? route('admin.schedule.update', $editing) : route('admin.schedule.store') }}" class="space-y-3">
            @csrf
            @if ($editing) @method('PUT') @endif
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-[2fr_1fr]">
                <x-field name="title" label="Nome" mark="required" minlength="3" maxlength="60" required :value="$source?->title" placeholder="Ex.: Atualização do servidor" />
                <x-form-select name="type" label="Tipo" mark="required" :options="$types" :selected="$source?->type ?? 'maintenance'" />
            </div>
            <x-textarea name="description" label="Descrição" mark="optional" rows="2" maxlength="300" :value="$source?->description"
                placeholder="O que muda para o jogador." />
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <x-field name="starts_at" type="datetime-local" label="Início" mark="required" required :value="$local($source?->starts_at)" />
                <div>
                    <x-field name="ends_at" type="datetime-local" label="Fim" mark="required" required :value="$local($source?->ends_at)" hint="Na manutenção, é a volta prevista." />
                    <div class="mt-1.5 flex flex-wrap gap-1">
                        @foreach ($durations as $label => $days)
                            <button type="button" class="rt-admin-chip" data-date-add="{{ $days }}" data-date-from="starts_at" data-date-to="ends_at" data-date-now="{{ $local(now()) }}">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <x-form-select name="notice_hours" label="Aviso no topo do site" :options="$noticeHours" placeholder="Sem aviso"
                    :selected="$source ? $source->notice_hours : 24" hint="Fica até o fim. O jogador pode fechar, menos durante a manutenção." />
                @if ($worlds)
                    <x-form-select name="world_id" label="Mundo" :options="$worlds" placeholder="Todos" :selected="$source?->world_id" />
                @endif
            </div>
            <div class="flex justify-end gap-2">
                @if ($source)
                    <x-button variant="secondary" size="sm" :href="route('admin.schedule')">Cancelar</x-button>
                @endif
                <x-button size="sm" :icon="$editing ? 'save' : 'calendar-plus'">{{ $editing ? 'Salvar' : 'Marcar' }}</x-button>
            </div>
        </form>
    </x-admin.card>

    <x-admin.card title="Próximos" icon="calendar-clock" flush>
        @if ($upcoming->isEmpty())
            <x-admin.empty icon="calendar-clock">Nada marcado.</x-admin.empty>
        @else
            <x-table scroll>
                <thead><tr><th>Evento</th><th>Quando</th><th>Aviso</th><th>Por</th><th>Ações</th></tr></thead>
                <tbody>
                    @foreach ($upcoming as $event)
                        <tr>
                            <td class="min-w-52 align-top">
                                <x-badge :variant="$stateBadges[$event->state()][1]" soft>{{ $stateBadges[$event->state()][0] }}</x-badge>
                                <x-badge :variant="$event->isMaintenance() ? 'warning' : 'neutral'" soft>{{ $event->typeLabel() }}</x-badge>
                                <span class="mt-1 block font-semibold">{{ $event->title }}</span>
                                @if ($event->worldLabel())<span class="block text-[11px] text-muted">{{ $event->worldLabel() }}</span>@endif
                            </td>
                            <td class="align-top whitespace-nowrap">
                                <x-date :value="$event->starts_at" /><span class="block text-muted">até <x-date :value="$event->ends_at" /></span>
                            </td>
                            <td class="align-top whitespace-nowrap">{{ $noticeHours[$event->notice_hours] ?? 'Sem aviso' }}</td>
                            <td class="align-top">{{ $event->author?->name ?? '—' }}</td>
                            <td class="align-top">
                                <div class="flex gap-1.5">
                                    <x-button variant="secondary" size="sm" icon="pencil" :href="route('admin.schedule', ['edit' => $event->id])">Editar</x-button>
                                    @if ($event->state() === 'active')
                                        <form method="POST" action="{{ route('admin.schedule.end', $event) }}" data-confirm="Encerrar agora? O aviso sai do site.">
                                            @csrf
                                            <x-button variant="secondary" size="sm" icon="square">Encerrar</x-button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('admin.schedule.destroy', $event) }}" data-confirm="Excluir da agenda? Some do calendário do site.">
                                        @csrf @method('DELETE')
                                        <x-button variant="danger" size="sm" icon="trash-2" aria-label="Excluir" data-tooltip="Excluir" />
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
    </x-admin.card>

    @if ($ended->isNotEmpty())
        <x-admin.card title="Encerrados" icon="history" flush>
            <x-table scroll>
                <thead><tr><th>Evento</th><th>Tipo</th><th>Quando</th><th>Por</th><th><span class="sr-only">Ações</span></th></tr></thead>
                <tbody>
                    @foreach ($ended as $event)
                        <tr>
                            <td>{{ $event->title }}</td>
                            <td>{{ $event->typeLabel() }}</td>
                            <td class="whitespace-nowrap text-[11px]"><x-date :value="$event->starts_at" /> → <x-date :value="$event->ends_at" /></td>
                            <td>{{ $event->author?->name ?? '—' }}</td>
                            <td class="text-right"><x-button variant="secondary" size="sm" icon="copy" :href="route('admin.schedule', ['copy' => $event->id])">Repetir</x-button></td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        </x-admin.card>
    @endif
@endsection
