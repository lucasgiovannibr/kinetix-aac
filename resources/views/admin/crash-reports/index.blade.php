@extends('layouts.admin')

@section('title', 'Erros do client')

@section('header')
    <x-admin.page-header title="Erros do client" :crumbs="['Suporte' => null]"
        description="Relatórios que o client envia quando fechou com erro na última sessão. Quem cancela a janela envia só versão, sistema e tipo do erro." />
@endsection

@section('content')
    @if ($common->isNotEmpty())
        <x-admin.card title="Mais comuns em 30 dias" icon="chart-column" flush>
            <x-table scroll>
                <thead><tr><th>Erro</th><th>Relatórios</th></tr></thead>
                <tbody>
                    @foreach ($common as $row)
                        <tr><td>{{ $row->exception }}</td><td><x-number :value="$row->total" /></td></tr>
                    @endforeach
                </tbody>
            </x-table>
        </x-admin.card>
    @endif

    <x-admin.card title="Relatórios" icon="triangle-alert" flush>
        <x-slot:actions>
            <div class="flex flex-wrap gap-1.5">
                <x-admin.chip :href="route('admin.crash-reports')" :active="! $full">Todos</x-admin.chip>
                <x-admin.chip :href="route('admin.crash-reports', ['full' => 1])" :active="$full">Só completos</x-admin.chip>
            </div>
        </x-slot:actions>
        @if ($reports->isEmpty())
            <x-admin.empty icon="circle-check">Nenhum relatório de erro.</x-admin.empty>
        @else
            <x-table scroll>
                <thead><tr><th>Data</th><th>Erro</th><th>Versão</th><th>Sistema</th><th>Comentário</th><th></th></tr></thead>
                <tbody>
                    @foreach ($reports as $report)
                        <tr>
                            <td class="whitespace-nowrap"><x-date :value="$report->created_at" /></td>
                            <td>{{ $report->exception ?? 'Não informado' }}</td>
                            <td class="whitespace-nowrap">{{ $report->app_version ?? '—' }}</td>
                            <td>{{ $report->operating_system ?? '—' }}</td>
                            <td class="max-w-md">{{ $report->full ? (str($report->comment)->limit(120)->value() ?: 'Sem comentário') : 'Só dados mínimos' }}</td>
                            <td><x-button variant="secondary" size="sm" icon="eye" :href="route('admin.crash-reports.show', $report)">Ver</x-button></td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
        <x-slot:footer>
            @if ($reports->hasPages())
                <x-pagination :paginator="$reports" label="relatórios" class="mb-2" />
            @endif
            <p class="text-[11px] text-muted">{{ $days > 0 ? "Relatórios são apagados depois de {$days} dias." : 'Relatórios não são apagados sozinhos.' }}</p>
        </x-slot:footer>
    </x-admin.card>
@endsection
