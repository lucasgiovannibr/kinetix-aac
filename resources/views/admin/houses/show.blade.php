@extends('layouts.admin')

@section('title', $house->name)

@section('header')
    <x-admin.page-header :title="$house->name" :crumbs="['Jogadores' => null, 'Casas' => route('admin.houses')]"
        :description="($house->town_name ?? 'Cidade '.$house->town_id).' · '.App\Support\DisplayNumber::format($house->size).' sqm'" />
@endsection

@section('content')
    <x-alert error="house" />

    @if ((int) $house->new_owner >= 0)
        <x-alert type="warning" icon="arrow-right-left" :title="$house->status[0]">
            @if ((int) $house->new_owner === 0)
                {{ $house->owner_name ?? 'O dono' }} perde a casa na próxima reinicialização do servidor. Os itens da casa vão para o depot.
            @else
                A casa passa para {{ $house->new_owner_name ?? 'o personagem '.$house->new_owner }} na próxima reinicialização do servidor. Os itens do dono atual vão para o depot dele.
            @endif
        </x-alert>
    @endif

    <div class="grid grid-cols-1 gap-3 lg:grid-cols-2">
        <x-admin.card title="Casa" icon="house" flush>
            <x-table variant="info">
                <tr><th>Situação</th><td><x-badge :variant="$house->status[1]" soft>{{ $house->status[0] }}</x-badge></td></tr>
                <tr><th>Cidade</th><td>{{ $house->town_name ?? 'Cidade '.$house->town_id }}</td></tr>
                <tr><th>Tamanho</th><td><x-number :value="$house->size" /> sqm · {{ $house->beds }} cama(s)</td></tr>
                <tr><th>Aluguel</th><td><x-gold :value="$house->rent" /> {{ $settings['rentPeriod'] }}</td></tr>
                @if ($house->guild_name)
                    <tr><th>Guildhall de</th><td><a href="{{ route('guilds.show', $house->guild_name) }}" class="rt-link" target="_blank" rel="noopener">{{ $house->guild_name }}</a></td></tr>
                @endif
                @if ((int) $house->bidder > 0)
                    <tr><th>Leilão</th><td>Maior lance de {{ $house->bidder_name }}: <x-gold :value="$house->highest_bid" /> · termina <x-date :value="(int) $house->bid_end_date" format="datetime" /></td></tr>
                @endif
                <tr><th>Número</th><td>{{ $house->id }}</td></tr>
            </x-table>
        </x-admin.card>

        <x-admin.card title="Dono" icon="user" flush>
            @if ($house->owner_name)
                <x-table variant="info">
                    <tr><th>Personagem</th><td><x-character.link :name="$house->owner_name" external /> <span class="text-[11px] text-muted">· <x-character.summary :vocation="(int) $house->owner_vocation" :level="(int) $house->owner_level" /></span></td></tr>
                    <tr><th>Conta</th><td><a href="{{ route('admin.players.show', $house->owner_account) }}" class="rt-link">Ver conta no painel</a></td></tr>
                    <tr><th>Último login</th><td><x-date :value="(int) $house->owner_lastlogin" format="relative" empty="Nunca" /></td></tr>
                    @if ($house->days_until_lost !== null)
                        <tr><th>Inatividade</th><td @class(['text-danger' => $house->days_until_lost <= App\Support\Houses::INACTIVE_WARNING_DAYS])>
                            @if ($house->days_until_lost > 0)
                                Perde a casa se ficar mais {{ $house->days_until_lost }} dia(s) sem entrar
                            @else
                                Já passou de {{ $settings['loseAfterDays'] }} dias sem entrar: perde na próxima reinicialização
                            @endif
                        </td></tr>
                    @endif
                    <tr><th>Aluguel pago até</th><td><x-date :value="(int) $house->paid" format="date" empty="—" /></td></tr>
                    <tr><th>Avisos de atraso</th><td @class(['text-danger' => (int) $house->warnings > 0])>{{ (int) $house->warnings > 0 ? $house->warnings.' de 7 (no 7º perde a casa)' : 'Nenhum' }}</td></tr>
                </x-table>
            @else
                <x-admin.empty icon="house">Casa sem dono.</x-admin.empty>
            @endif
        </x-admin.card>
    </div>

    @if ($canManage && $settings['transferOnRestart'])
        <x-admin.card title="Mudar de dono" icon="arrow-right-left">
            @if ((int) $house->new_owner >= 0)
                <form method="POST" action="{{ route('admin.houses.cancel', $house->id) }}" class="flex flex-wrap items-center justify-between gap-2"
                    data-confirm="Desmarcar {{ (int) $house->new_owner === 0 ? 'o despejo' : 'a transferência' }}? A casa continua como está.">
                    @csrf
                    <p class="text-xs text-muted">Já tem uma mudança marcada. Desmarque antes de marcar outra.</p>
                    <x-button variant="secondary" size="sm" icon="undo-2">Desmarcar</x-button>
                </form>
            @else
                <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                    <form method="POST" action="{{ route('admin.houses.transfer', $house->id) }}" class="space-y-2"
                        data-confirm="Passar {{ $house->name }} para outro personagem na próxima reinicialização?">
                        @csrf
                        <p class="text-xs font-semibold">Transferir para outro personagem</p>
                        <x-field name="character" label="Personagem" mark="required" maxlength="30" required placeholder="Nome exato" icon="user" />
                        <x-field name="reason" id="transfer-reason" label="Motivo" mark="required" minlength="5" maxlength="255" required placeholder="Ex.: Ticket #123, compra registrada" />
                        <div class="flex justify-end"><x-button size="sm" icon="arrow-right-left">Marcar transferência</x-button></div>
                    </form>
                    @if ((int) $house->owner > 0)
                        <form method="POST" action="{{ route('admin.houses.evict', $house->id) }}" class="space-y-2"
                            data-confirm="Despejar {{ $house->owner_name }} de {{ $house->name }}? A casa fica livre na próxima reinicialização." data-confirm-variant="danger">
                            @csrf
                            <p class="text-xs font-semibold">Despejar o dono</p>
                            <x-field name="reason" id="evict-reason" label="Motivo" mark="required" minlength="5" maxlength="255" required placeholder="Ex.: Casa usada para trapar outros jogadores" />
                            <div class="flex justify-end"><x-button variant="danger" size="sm" icon="door-open">Marcar despejo</x-button></div>
                        </form>
                    @endif
                </div>
                <p class="mt-3 text-[11px] text-muted">Nada muda agora: o servidor aplica na próxima reinicialização e leva os itens da casa para o depot do dono atual.</p>
            @endif
        </x-admin.card>
    @endif

    <x-admin.card title="Histórico no painel" icon="history" flush>
        @if ($history->isEmpty())
            <x-admin.empty icon="history">Nenhuma ação da equipe nesta casa.</x-admin.empty>
        @else
            <x-timeline>
                @foreach ($history as $log)
                    <x-timeline.item :title="$log->actionLabel()" icon="arrow-right-left" :variant="$log->isSensitive() ? 'warning' : 'neutral'" :date="$log->created_at" :by="$log->actor?->name">
                        @if ($log->reason)<p>{{ $log->reason }}</p>@endif
                        @foreach ($log->details() as $label => $value)
                            <p class="text-[11px] text-muted">{{ $label }}: {{ $value }}</p>
                        @endforeach
                    </x-timeline.item>
                @endforeach
            </x-timeline>
        @endif
    </x-admin.card>
@endsection
