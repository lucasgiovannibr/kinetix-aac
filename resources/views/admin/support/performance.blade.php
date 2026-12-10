@extends('layouts.admin')

@section('title', 'Desempenho do suporte')

@section('header')
    <x-admin.page-header title="Desempenho do suporte" :crumbs="['Suporte' => null]"
        description="Quanto o jogador espera pela primeira resposta, quantos tickets saem no prazo, as notas que a equipe recebe e o trabalho de cada pessoa." />
@endsection

@section('content')
    <div class="flex flex-wrap items-center gap-1.5">
        @foreach ($periods as $value => $label)
            <x-admin.chip :href="route('admin.support.performance', ['days' => $value === 30 ? null : $value])" :active="$days === $value">{{ $label }}</x-admin.chip>
        @endforeach
    </div>

    @if ($stats['late'] > 0)
        <x-alert type="warning" title="Tickets fora do prazo agora">
            <x-number :value="$stats['late']" /> de <x-number :value="$stats['waiting']" /> tickets aguardando a equipe já passaram do prazo.
            <a href="{{ route('admin.tickets') }}" class="font-semibold text-link underline">Abrir a fila</a>
        </x-alert>
    @endif

    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-admin.kpi label="Tickets abertos" icon="inbox"
            :hint="App\Support\DisplayNumber::format($stats['answered']).' com resposta'"><x-number :value="$stats['opened']" /></x-admin.kpi>
        <x-admin.kpi label="Primeira resposta" icon="timer" hint="Tempo mediano"
            :alert="$stats['onTime'] !== null && $stats['onTime'] < 80">{{ $stats['firstResponse'] === null ? '—' : App\Support\DisplayDuration::minutes($stats['firstResponse']) }}</x-admin.kpi>
        <x-admin.kpi label="Respondidos no prazo" icon="alarm-clock" hint="Prazo por prioridade"
            :alert="$stats['onTime'] !== null && $stats['onTime'] < 80">{{ $stats['onTime'] === null ? '—' : $stats['onTime'].'%' }}</x-admin.kpi>
        <x-admin.kpi label="Nota dos jogadores" icon="star"
            :hint="$stats['ratings'] ? App\Support\DisplayNumber::format($stats['ratings']).' '.($stats['ratings'] === 1 ? 'avaliação' : 'avaliações') : 'Nenhuma avaliação'"
            :alert="$stats['rating'] !== null && $stats['rating'] < 3.5">
            @if ($stats['rating'] === null)
                —
            @else
                <x-number :value="$stats['rating']" :decimals="1" /> / 5
            @endif
        </x-admin.kpi>
    </div>

    <x-admin.card title="Tickets abertos por dia" icon="chart-column">
        <x-admin.bars :bars="$stats['daily']" label="Tickets abertos por dia" unit="tickets"
            :from="$stats['daily'][0]['label']" :to="end($stats['daily'])['label']" />
    </x-admin.card>

    <x-admin.card title="Por pessoa" icon="users" flush>
        <x-table scroll class="min-w-max">
            <thead>
                <tr>
                    <th>Equipe</th>
                    <th class="text-right" data-tooltip="Mensagens enviadas aos jogadores">Respostas</th>
                    <th class="text-right" data-tooltip="Tickets diferentes em que respondeu">Tickets</th>
                    <th class="text-right">Fechados</th>
                    <th class="text-right" data-tooltip="Tickets em que foi a primeira pessoa da equipe a responder">1ª resposta</th>
                    <th class="text-right" data-tooltip="Metade das primeiras respostas desta pessoa saiu em até esse tempo">Tempo da 1ª</th>
                    <th class="text-right" data-tooltip="Nota dos tickets em que foi a última pessoa da equipe a falar">Nota</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($stats['people'] as $person)
                    <tr>
                        <td>
                            <span class="flex items-center gap-2">
                                <x-avatar :name="$person['name']" size="sm" />
                                <span>
                                    <span class="block font-semibold">{{ $person['name'] }}</span>
                                    <span class="block text-[10px] text-muted">{{ $person['role'] }}</span>
                                </span>
                            </span>
                        </td>
                        <td class="text-right"><x-number :value="$person['replies']" /></td>
                        <td class="text-right"><x-number :value="$person['tickets']" /></td>
                        <td class="text-right"><x-number :value="$person['closed']" /></td>
                        <td class="text-right"><x-number :value="$person['first']" /></td>
                        <td class="text-right">{{ $person['firstResponse'] === null ? '—' : App\Support\DisplayDuration::minutes($person['firstResponse']) }}</td>
                        <td class="text-right">
                            @if ($person['rating'] === null)
                                <span class="text-muted">—</span>
                            @else
                                <x-badge :variant="$person['rating'] >= 4 ? 'success' : ($person['rating'] >= 3 ? 'warning' : 'danger')" soft icon="star">
                                    <x-number :value="$person['rating']" :decimals="1" />
                                </x-badge>
                                <span class="text-[10px] text-muted">({{ $person['ratings'] }})</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7"><x-admin.empty icon="users">Ninguém da equipe atende tickets.</x-admin.empty></td></tr>
                @endforelse
            </tbody>
        </x-table>
        <x-slot:footer>
            <p class="text-[11px] text-muted">Respostas e fechamentos vêm do log de auditoria. A nota de um ticket conta para quem falou por último com o jogador.</p>
        </x-slot:footer>
    </x-admin.card>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
        <x-admin.card title="Por categoria" icon="tags" flush>
            @if (! $stats['categories'])
                <x-admin.empty icon="inbox">Nenhum ticket aberto no período.</x-admin.empty>
            @else
                <x-table>
                    <thead>
                        <tr><th>Categoria</th><th class="text-right">Abertos</th><th class="text-right">1ª resposta</th><th class="text-right">No prazo</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($stats['categories'] as $category)
                            <tr>
                                <td>{{ $category['label'] }}</td>
                                <td class="text-right"><x-number :value="$category['opened']" /></td>
                                <td class="text-right">{{ $category['firstResponse'] === null ? '—' : App\Support\DisplayDuration::minutes($category['firstResponse']) }}</td>
                                <td class="text-right">
                                    @if ($category['onTime'] === null)
                                        <span class="text-muted">—</span>
                                    @else
                                        <x-badge :variant="$category['onTime'] >= 80 ? 'success' : ($category['onTime'] >= 50 ? 'warning' : 'danger')" soft>{{ $category['onTime'] }}%</x-badge>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            @endif
            <x-slot:footer><p class="text-[11px] text-muted">Prazos: {{ $deadlines }}.</p></x-slot:footer>
        </x-admin.card>

        <x-admin.card title="Avaliações ruins" icon="thumbs-down" flush>
            @if (! $stats['lowRatings'])
                <x-admin.empty icon="star">Nenhuma nota {{ App\Support\SupportStats::LOW_RATING }} ou menor no período.</x-admin.empty>
            @else
                <x-table>
                    <thead><tr><th>Ticket</th><th>Nota</th><th>Atendido por</th></tr></thead>
                    <tbody>
                        @foreach ($stats['lowRatings'] as $row)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.tickets.show', $row['ticket']) }}" class="font-semibold text-link">#{{ $row['ticket']->id }} {{ $row['ticket']->subject }}</a>
                                    @if ($row['ticket']->rating_comment)
                                        <span class="block text-[11px] text-muted">"{{ $row['ticket']->rating_comment }}"</span>
                                    @endif
                                    <x-date :value="$row['ticket']->rated_at" format="relative" class="block text-[10px] text-muted" />
                                </td>
                                <td><x-badge variant="danger" soft icon="star">{{ $row['ticket']->rating }}</x-badge></td>
                                <td>{{ $row['by'] ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            @endif
        </x-admin.card>
    </div>
@endsection
