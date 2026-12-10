@props(['logs'])
{{--
    Props:
    logs: coleção (ou paginator) de App\Models\StaffAuditLog com `actor` carregado

    Tabela do log de auditoria da equipe (data, quem, ação, alvo, motivo, IP). O alvo vira link para a página dele no
    painel (quando a conta pode abrir) e ganha um atalho para ver todo o histórico daquele alvo no log.
    Ações sensíveis (dinheiro, acesso, punição) ficam destacadas.

    <x-admin.audit-table :logs="$logs" />
--}}
@php
    $viewer = auth()->user();
    $canAudit = $viewer?->can('audit.view');
@endphp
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
                <tr @class(['rt-admin-row-alert' => $log->isSensitive()])>
                    <td class="whitespace-nowrap" title="{{ $log->created_at->locale('pt_BR')->diffForHumans() }}">{{ $log->created_at->setTimezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                    <td>
                        @if ($log->account_id && $canAudit)
                            <a href="{{ route('admin.audit', ['actor' => $log->account_id]) }}" class="rt-link" title="Ver tudo o que {{ $log->actor?->name }} fez">{{ $log->actor?->name ?? '#'.$log->account_id }}</a>
                        @else
                            {{ $log->actor?->name ?? 'Terminal' }}
                        @endif
                    </td>
                    <td>
                        <span @class(['font-semibold' => $log->isSensitive()])>{{ $log->actionLabel() }}</span>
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
                    <td>
                        @if ($url = $log->targetUrl($viewer))
                            <a href="{{ $url }}" class="rt-link">{{ $log->target_label ?? '#'.$log->target_id }}</a>
                        @else
                            {{ $log->target_label ?? '—' }}
                        @endif
                        @if ($log->target_type && $log->target_id && $canAudit)
                            <a href="{{ route('admin.audit', ['target' => $log->target_type.':'.$log->target_id]) }}" class="ml-1 text-muted hover:text-link" title="Histórico deste alvo no log" aria-label="Histórico deste alvo no log"><x-icon name="history" class="inline h-3 w-3" /></a>
                        @endif
                    </td>
                    <td class="max-w-xs whitespace-normal">{{ $log->reason ?? '—' }}</td>
                    <td class="whitespace-nowrap text-muted" @if ($log->user_agent) title="{{ $log->user_agent }}" @endif>{{ $log->ip ?? '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </x-table>
@endif
