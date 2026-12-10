@props(['logs'])
{{--
    Props:
    logs: coleção (ou paginator) de App\Models\StaffAuditLog com `actor` carregado

    Tabela do log de auditoria da equipe (data, quem, ação, alvo, motivo, IP).

    <x-admin.audit-table :logs="$logs" />
--}}
@if (collect($logs)->isEmpty())
    <p {{ $attributes->class('py-6 text-center text-xs text-muted') }}>Nenhuma ação registrada.</p>
@else
    <x-table scroll {{ $attributes }}>
        <thead>
            <tr>
                <th class="whitespace-nowrap">Data</th>
                <th>Quem</th>
                <th>Ação</th>
                <th>Alvo</th>
                <th>Motivo</th>
                <th>IP</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($logs as $log)
                <tr>
                    <td class="whitespace-nowrap">{{ $log->created_at->setTimezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                    <td>{{ $log->actor?->name ?? 'Console' }}</td>
                    <td>
                        {{ $log->actionLabel() }}
                        @if ($log->world)<x-badge variant="info" soft class="ml-1">{{ $log->world }}</x-badge>@endif
                        @if ($details = $log->details())
                            <details class="rt-admin-details">
                                <summary>Detalhes</summary>
                                <dl>
                                    @foreach ($details as $label => $value)
                                        <dt>{{ $label }}</dt><dd>{{ $value }}</dd>
                                    @endforeach
                                </dl>
                            </details>
                        @endif
                    </td>
                    <td>{{ $log->target_label ?? '—' }}</td>
                    <td>{{ $log->reason ?? '—' }}</td>
                    <td class="whitespace-nowrap text-muted">{{ $log->ip ?? '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </x-table>
@endif
