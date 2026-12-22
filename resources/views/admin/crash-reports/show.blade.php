@extends('layouts.admin')

@section('title', 'Erro do client #'.$report->id)

@section('header')
    <x-admin.page-header :title="$report->exception ?? 'Relatório #'.$report->id" :crumbs="['Suporte' => null, 'Erros do client' => route('admin.crash-reports')]"
        description="Relatório #{{ $report->id }}.">
        <x-slot:badges>
            <x-badge :variant="$report->full ? 'success' : 'neutral'" soft>{{ $report->full ? 'Completo' : 'Só dados mínimos' }}</x-badge>
        </x-slot:badges>
        <x-slot:meta>
            <x-admin.meta icon="calendar-clock"><x-date :value="$report->created_at" /></x-admin.meta>
            @if ($report->character_name)<x-admin.meta icon="user">{{ $report->character_name }}</x-admin.meta>@endif
        </x-slot:meta>
    </x-admin.page-header>
@endsection

@section('content')
    @if (filled($report->comment))
        <x-admin.card title="O que o jogador fazia" icon="message-square-text">
            <p class="whitespace-pre-line text-[12px]">{{ $report->comment }}</p>
        </x-admin.card>
    @endif

    <x-admin.card title="Dados mínimos" icon="list">
        <pre class="overflow-x-auto text-[11px]">{{ $report->minimal }}</pre>
    </x-admin.card>

    @if (filled($report->report))
        <x-admin.card title="Relatório completo" icon="scroll-text">
            <pre class="overflow-x-auto text-[11px]">{{ $report->report }}</pre>
        </x-admin.card>
    @endif

    <form method="POST" action="{{ route('admin.crash-reports.destroy', $report) }}" class="flex justify-end" data-confirm="Excluir este relatório? Não dá para desfazer.">
        @csrf @method('DELETE')
        <x-button variant="danger" size="sm" icon="trash-2">Excluir relatório</x-button>
    </form>
@endsection
