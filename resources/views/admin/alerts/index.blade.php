@extends('layouts.admin')

@section('title', 'Alertas no Discord')

@section('header')
    <x-admin.page-header title="Alertas no Discord" :crumbs="['Sistema' => null]"
        description="Avisos automáticos num canal da equipe, conferidos a cada 5 minutos. Cada problema é avisado uma vez; vários do mesmo tipo vão juntos." />
@endsection

@section('content')
    <x-alert error="alerts" />

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
        <x-admin.card title="Situação" icon="bell-ring" class="self-start">
            @if ($enabled)
                <x-alert type="success" title="Alertas ligados">
                    O webhook está configurado.{{ $hasRole ? ' Quando um mundo cai, o cargo configurado é marcado.' : ' Nenhum cargo é marcado quando um mundo cai (OT_ALERTS_DISCORD_ROLE vazio).' }}
                </x-alert>
            @else
                <x-alert type="warning" title="Alertas desligados">
                    No Discord: Configurações do canal da equipe › Integrações › Webhooks › Novo webhook › Copiar URL.
                    Cole a URL em <code>OT_ALERTS_DISCORD_WEBHOOK</code> no .env do servidor. Opcional: o ID de um cargo em <code>OT_ALERTS_DISCORD_ROLE</code> para marcá-lo quando um mundo cair.
                </x-alert>
            @endif
            <form method="POST" action="{{ route('admin.alerts.test') }}" class="mt-3">
                @csrf
                <x-button variant="secondary" icon="send" :disabled="! $enabled">Enviar mensagem de teste</x-button>
            </form>
        </x-admin.card>

        <x-admin.card title="O que é avisado" icon="list-checks" flush class="self-start">
            <x-table variant="info">
                <tbody>
                    <tr><th>Mundo fora do ar</th><td>Dois retratos seguidos sem resposta (cerca de 5 min). Avisa de novo quando volta.@if ($openOutages) <x-badge variant="danger" soft>{{ $openOutages }} em aberto</x-badge>@endif</td></tr>
                    <tr><th>Pedido pago sem crédito</th><td>Pago há mais de {{ config('ot.alerts.uncredited_minutes') }} min e as coins ou o VIP ainda não entraram.</td></tr>
                    <tr><th>Ticket fora do prazo</th><td>Prioridade urgente ou alta sem resposta da equipe no prazo.</td></tr>
                    <tr><th>Fraude grave</th><td>Alerta novo de gravidade "Grave" no Antifraude.</td></tr>
                    <tr><th>Aprovação de coins</th><td>Pedido novo de ajuste de coins esperando outra pessoa da equipe aprovar.</td></tr>
                    <tr><th>Denúncias acumuladas</th><td>Personagem com {{ config('ot.tickets.report_hot') }} ou mais denúncias em aberto.</td></tr>
                </tbody>
            </x-table>
        </x-admin.card>
    </div>

    <x-admin.card title="Avisos enviados" icon="history" flush>
        @if ($alerts->isEmpty())
            <x-admin.empty icon="bell">Nenhum aviso enviado ainda.</x-admin.empty>
        @else
            <x-table scroll>
                <thead><tr><th>Enviado em</th><th>Tipo</th><th>Aviso</th><th>Resolvido</th></tr></thead>
                <tbody>
                    @foreach ($alerts as $alert)
                        <tr>
                            <td class="whitespace-nowrap"><x-date :value="$alert->sent_at" /></td>
                            <td class="whitespace-nowrap">{{ $alert->kindLabel() }}</td>
                            <td>{{ str($alert->title)->replaceMatches('/\[(.*?)\]\(.*?\)/', '$1') }}</td>
                            <td class="whitespace-nowrap">
                                @if ($alert->kind !== 'world_down')
                                    <span class="text-muted">—</span>
                                @elseif ($alert->resolved_at)
                                    <x-date :value="$alert->resolved_at" format="d/m H:i" />
                                @else
                                    <x-badge variant="danger" soft>Ainda fora do ar</x-badge>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
            <x-pagination :paginator="$alerts" label="Páginas dos avisos" class="p-3" />
        @endif
    </x-admin.card>
@endsection
