@extends('layouts.admin')

@section('title', 'Ticket #'.$ticket->id)

@section('header')
    <x-admin.page-header :title="'#'.$ticket->id.' · '.$ticket->subject" :crumbs="['Suporte' => null, 'Tickets' => route('admin.tickets')]">
        <x-slot:badges>
            <x-ticket.status :ticket="$ticket" />
            <x-ticket.deadline :ticket="$ticket" />
            @if ($ticket->isGuest())<x-badge variant="purple" soft icon="key-round">Recuperação sem login</x-badge>@endif
            @if ($ticket->fromGame())<x-badge variant="info" soft icon="gamepad-2">Aberto pelo jogo</x-badge>@endif
            @if ($ticket->merged_into_id)<x-badge variant="neutral" soft icon="git-merge">Mesclado no #{{ $ticket->merged_into_id }}</x-badge>@endif
        </x-slot:badges>
        <x-slot:meta>
            <x-admin.meta icon="tag">{{ $ticket->categoryLabel() }}</x-admin.meta>
            <x-admin.meta icon="calendar">Aberto em <x-date :value="$ticket->created_at" /></x-admin.meta>
            <x-admin.meta icon="user">{{ $account?->name ?? ($ticket->account_id ? 'Conta #'.$ticket->account_id : 'Conta não encontrada') }}@if ($ticket->character_name) · {{ $ticket->character_name }}@endif</x-admin.meta>
            @if ($ticket->reported_name)<x-admin.meta icon="user-x">Denunciado: {{ $ticket->reported_name }}</x-admin.meta>@endif
            <x-admin.meta icon="user-check">{{ $assignee ? 'Responsável: '.($assignee->id === auth()->id() ? 'você' : $assignee->name) : 'Sem responsável' }}</x-admin.meta>
        </x-slot:meta>
        <x-slot:actions>
            <form method="POST" action="{{ route('admin.tickets.assign', $ticket) }}">
                @csrf
                @if ($ticket->assigned_to === auth()->id())
                    <input type="hidden" name="to" value="none">
                    <x-button variant="secondary" size="sm" icon="user-minus">Largar ticket</x-button>
                @else
                    <input type="hidden" name="to" value="me">
                    <x-button size="sm" icon="user-check" :data-confirm="$assignee ? 'O ticket está com '.$assignee->name.'. Assumir mesmo assim?' : null">Assumir</x-button>
                @endif
            </form>
            @if ($staff->except($ticket->assigned_to ?? 0)->isNotEmpty())
                <form method="POST" action="{{ route('admin.tickets.assign', $ticket) }}" class="flex items-center gap-1.5">
                    @csrf
                    <x-select name="to" :options="$staff->except($ticket->assigned_to ?? 0)->all()" placeholder="Passar para..." aria-label="Passar o ticket para" class="w-40" required />
                    <x-button variant="secondary" size="sm" icon="forward" aria-label="Passar ticket">Passar</x-button>
                </form>
            @endif
        </x-slot:actions>
    </x-admin.page-header>
@endsection

@section('content')
    <div class="grid grid-cols-1 gap-4 xl:grid-cols-[2fr_1fr]">
        <div class="space-y-4">
            <x-admin.card title="Conversa" icon="messages-square">
                <x-ticket.thread :ticket="$ticket" attachment-route="admin.tickets.attachment" staff-names />
            </x-admin.card>

            <x-admin.card title="Responder" icon="message-square-reply">
                @if ($ticket->isClosed())
                    <x-admin.empty icon="lock">Este ticket está fechado. Para responder, reabra o ticket no quadro Situação.</x-admin.empty>
                @else
                    <form method="POST" action="{{ route('admin.tickets.reply', $ticket) }}" class="space-y-3">
                        @csrf
                        <input type="hidden" name="reply_id" id="ticket-reply-id" value="{{ old('reply_id') }}">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="text-[11px] font-semibold text-muted">Mensagens prontas:</span>
                            @foreach ($replies['shortcuts'] as $reply)
                                <x-ticket.reply-button :reply="$reply" :text="$reply->textFor($ticket, $account?->name)" target="#ticket-reply-body" />
                            @endforeach
                            @if ($replies['others']->isNotEmpty())
                                <x-button type="button" variant="secondary" size="sm" icon="chevron-down" data-toggle-target="#ticket-replies-more"
                                    aria-controls="ticket-replies-more" aria-expanded="false">Mais {{ $replies['others']->count() }}</x-button>
                            @endif
                            <a href="{{ route('admin.ticket-replies') }}" class="rt-link text-[11px]">Editar mensagens</a>
                        </div>
                        @if ($replies['others']->isNotEmpty())
                            <div id="ticket-replies-more" class="hidden space-y-2">
                                @foreach ($replies['others']->groupBy(fn ($reply) => $reply->categoryLabel()) as $category => $group)
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="text-[11px] text-muted">{{ $category }}:</span>
                                        @foreach ($group as $reply)
                                            <x-ticket.reply-button :reply="$reply" :text="$reply->textFor($ticket, $account?->name)" target="#ticket-reply-body" />
                                        @endforeach
                                    </div>
                                @endforeach
                            </div>
                        @endif
                        <x-textarea name="body" id="ticket-reply-body" label="Mensagem" rows="7" maxlength="5000" required
                            hint="O jogador vê a resposta assinada como Equipe. Seu nome fica só no painel e no log." />
                        <div class="flex flex-wrap items-end justify-between gap-3">
                            <x-form-select name="then" label="Enviar como" class="sm:w-72"
                                :options="['answered' => 'Resposta: marcar como respondido', 'closed' => 'Resposta: e fechar o ticket', 'note' => 'Nota interna (o jogador não vê)']" selected="answered" />
                            <x-button variant="success" icon="send">Enviar</x-button>
                        </div>
                    </form>
                @endif
            </x-admin.card>
        </div>

        <div class="space-y-4">
            <x-admin.card title="Jogador" icon="user">
                <x-table variant="info">
                    <tr>
                        <th>Conta</th>
                        <td>
                            @if ($account && $canViewAccount)
                                <a href="{{ route('admin.players.show', $account->id) }}" class="rt-link font-semibold">{{ $account->name }}</a>
                            @else
                                {{ $account?->name ?? 'Conta #'.$ticket->account_id.' (não existe mais)' }}
                            @endif
                        </td>
                    </tr>
                    @if ($ticket->isGuest())
                        <tr><th>Contato</th><td class="break-all">{{ $ticket->guest_email }} <span class="text-muted">(informado no pedido)</span></td></tr>
                    @endif
                    <tr><th>Citado no ticket</th><td>{{ $ticket->character_name ?: '—' }} @if (in_array($ticket->character_name, $online, true))<x-badge variant="success" soft>Online</x-badge>@endif</td></tr>
                    @if ($ticket->reported_name)
                        <tr><th>Denunciado</th><td><x-character.link :name="$ticket->reported_name" class="font-semibold" external /> @if (in_array($ticket->reported_name, $online, true))<x-badge variant="success" soft>Online agora</x-badge>@endif
                            @if ($reportCount > 0)
                                <x-button variant="secondary" size="sm" icon="flag" class="mt-1"
                                    :href="route('admin.reports.show', ['name' => $ticket->reported_name])">Ver {{ $reportCount }} {{ $reportCount === 1 ? 'denúncia' : 'denúncias' }} na fila</x-button>
                            @endif
                            @if ($reportedPlayer)
                                @can('players.ban')
                                    <x-button variant="secondary" size="sm" icon="pencil-line" class="mt-1"
                                        :href="route('admin.players.show', ['account' => $reportedPlayer->account_id, 'tab' => 'requirements', 'type' => 'rename_character', 'player' => $reportedPlayer->id, 'ticket' => $ticket->id])">Pedir troca de nome</x-button>
                                    <x-button variant="danger" size="sm" icon="gavel" class="mt-1"
                                        :href="route('admin.players.show', ['account' => $reportedPlayer->account_id, 'tab' => 'security', 'ticket' => $ticket->id, 'reason' => $reportedBanReason]).'#banir'">Banir conta</x-button>
                                @endcan
                            @endif
                        </td></tr>
                    @endif
                    <tr><th>Tickets</th><td>{{ $ticketCount }} no total</td></tr>
                    @if ($account?->email && $canViewAccount)
                        <tr><th>E-mail</th><td class="break-all">{{ $account->email }}</td></tr>
                    @endif
                </x-table>
                @if ($characters->isNotEmpty())
                    <p class="mb-1 mt-3 text-[11px] font-semibold text-muted">Personagens da conta</p>
                    <ul class="space-y-1 text-xs">
                        @foreach ($characters as $character)
                            <li class="flex justify-between gap-2">
                                <x-character.link :name="$character->name" class="truncate" external />
                                <x-character.summary :vocation="(int) $character->vocation" :level="$character->level" class="shrink-0 text-muted" />
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-admin.card>

            @if ($accountContext)
                <x-admin.card title="Contexto da conta" icon="notebook-pen">
                    <x-admin.account-context :context="$accountContext" :href="route('admin.players.show', $ticket->account_id)" />
                </x-admin.card>
            @endif

            @if ($recovery)
                <x-admin.card title="Provas de propriedade" icon="shield-question">
                    <p class="mb-2 text-xs">{{ $recovery['passed'] }} de {{ count($recovery['checks']) }} conferem com a conta. Confirme por resposta antes de mexer no acesso.</p>
                    <x-table variant="info">
                        @foreach ($recovery['checks'] as $check)
                            <tr>
                                <th>{{ $check['label'] }}</th>
                                <td>
                                    @if ($check['ok'] === true)<x-badge variant="success" soft icon="check">Confere</x-badge>
                                    @elseif ($check['ok'] === false)<x-badge variant="danger" soft icon="x">Não confere</x-badge>
                                    @else<x-badge variant="neutral" soft>Não informado</x-badge>@endif
                                    @if ($check['note'])<span class="block text-[11px] text-muted">{{ $check['note'] }}</span>@endif
                                </td>
                            </tr>
                        @endforeach
                    </x-table>
                </x-admin.card>
            @endif

            @if ($ticket->rating !== null)
                <x-admin.card title="Avaliação do jogador" icon="star">
                    <x-ticket.stars :value="$ticket->rating" />
                    @if ($ticket->rating_comment)<p class="mt-1 whitespace-pre-line text-xs">{{ $ticket->rating_comment }}</p>@endif
                    <p class="mt-1 text-[10px] text-muted">Em <x-date :value="$ticket->rated_at" /></p>
                </x-admin.card>
            @endif

            @if ($ticket->detailRows() || $ticket->shopOrder)
                <x-admin.card title="Detalhes do ticket" icon="clipboard-list">
                    <x-table variant="info">
                        @foreach ($ticket->detailRows() as $label => $value)
                            <tr><th>{{ $label }}</th><td class="whitespace-pre-line">{{ $value }}</td></tr>
                        @endforeach
                        @if ($order = $ticket->shopOrder)
                            <tr>
                                <th>Pedido</th>
                                <td>
                                    @if ($canViewPayments)
                                        <a href="{{ route('admin.payments.show', $order) }}" class="rt-link font-semibold">#{{ $order->id }}</a>
                                    @else
                                        #{{ $order->id }}
                                    @endif
                                    {{ $order->product_name }}
                                </td>
                            </tr>
                            <tr><th>Valor</th><td>{{ \App\Support\Shop::money((int) $order->amount, $order->currency) }}</td></tr>
                            <tr>
                                <th>Situação</th>
                                <td>
                                    <x-badge :variant="\App\Models\ShopOrder::STATUS_VARIANTS[$order->status] ?? 'neutral'" soft>{{ \App\Models\ShopOrder::STATUSES[$order->status] ?? $order->status }}</x-badge>
                                    @if ($order->awaitingCredit())<x-badge variant="warning" soft>Falta creditar</x-badge>@endif
                                </td>
                            </tr>
                            <tr><th>Criado</th><td><x-date :value="$order->created_at" />@if ($order->paid_at) · pago em <x-date :value="$order->paid_at" />@endif</td></tr>
                        @endif
                    </x-table>
                </x-admin.card>
            @endif

            @if ($punishments['ban'] || $punishments['history']->isNotEmpty())
                <x-admin.card title="Punições da conta" icon="gavel">
                    @if ($ban = $punishments['ban'])
                        <x-alert type="error" class="mb-2">Banida: {{ $ban->reason }} — desde <x-date :value="$ban->banned_at" />, {{ $ban->until ? 'até '.$ban->until->format('d/m/Y H:i') : 'permanente' }}. Por {{ $ban->by }}.</x-alert>
                    @endif
                    @if ($punishments['history']->isNotEmpty())
                        <ul class="space-y-1 text-xs">
                            @foreach ($punishments['history']->take(5) as $past)
                                <li><span class="text-muted"><x-date :value="$past->banned_at" format="date" /></span> · {{ $past->reason }} <span class="text-muted">({{ $past->by }})</span></li>
                            @endforeach
                        </ul>
                    @endif
                </x-admin.card>
            @endif

            <x-admin.card title="Situação" icon="settings-2">
                <form method="POST" action="{{ route('admin.tickets.status', $ticket) }}">
                    @csrf
                    @if ($ticket->isClosed())
                        <input type="hidden" name="status" value="open">
                        <p class="mb-2 text-xs">Este ticket está fechado. O jogador não pode mais responder.</p>
                        <x-button variant="secondary" size="sm" icon="rotate-ccw" block>Reabrir ticket</x-button>
                    @else
                        <input type="hidden" name="status" value="closed">
                        <p class="mb-2 text-xs">Fechar sem responder (ex.: duplicado ou resolvido no jogo).</p>
                        <x-button variant="secondary" size="sm" icon="lock" block data-confirm="Fechar o ticket #{{ $ticket->id }} sem responder?">Fechar ticket</x-button>
                    @endif
                </form>
                <form method="POST" action="{{ route('admin.tickets.priority', $ticket) }}" class="mt-3 border-t border-line pt-3">
                    @csrf
                    <x-form-select name="priority" label="Prioridade" :options="\App\Models\Ticket::PRIORITIES" :selected="$ticket->priority"
                        :hint="'Prazo de resposta: '.\App\Models\Ticket::deadlineSummary().'.'" />
                    <x-button variant="secondary" size="sm" icon="flag" block class="mt-2">Mudar prioridade</x-button>
                </form>
                <form method="POST" action="{{ route('admin.tickets.category', $ticket) }}" class="mt-3 border-t border-line pt-3">
                    @csrf
                    <x-form-select name="category" label="Categoria" :options="\App\Models\Ticket::CATEGORIES" :selected="$ticket->category"
                        hint="Corrija quando o jogador escolher a categoria errada." />
                    <x-button variant="secondary" size="sm" icon="tag" block class="mt-2">Mudar categoria</x-button>
                </form>
                @if ($knownIssues->isNotEmpty() || $ticket->knownIssue)
                    <form method="POST" action="{{ route('admin.tickets.issue', $ticket) }}" class="mt-3 border-t border-line pt-3">
                        @csrf
                        <x-form-select name="known_issue_id" label="Problema conhecido" placeholder="Nenhum"
                            :options="$ticket->knownIssue ? $knownIssues->put($ticket->knownIssue->id, $ticket->knownIssue->title)->all() : $knownIssues->all()"
                            :selected="$ticket->known_issue_id" hint="Ao resolver o problema, este ticket recebe a resposta." />
                        <x-button variant="secondary" size="sm" icon="link" block class="mt-2">Ligar ao problema</x-button>
                    </form>
                @endif
                @if ($mergeTargets->isNotEmpty())
                    <form method="POST" action="{{ route('admin.tickets.merge', $ticket) }}" class="mt-3 border-t border-line pt-3"
                        data-confirm="Mesclar o #{{ $ticket->id }} no ticket escolhido? A conversa passa para lá e este fecha.">
                        @csrf
                        <x-form-select name="into" label="Mesclar em" placeholder="Escolha o ticket..." required
                            :options="$mergeTargets->mapWithKeys(fn ($t) => [$t->id => '#'.$t->id.' '.$t->subject])->all()"
                            hint="Para tickets repetidos da mesma conta: a conversa toda passa para o escolhido." />
                        <x-button variant="secondary" size="sm" icon="git-merge" block class="mt-2">Mesclar</x-button>
                    </form>
                @endif
            </x-admin.card>

            @if ($otherTickets->isNotEmpty())
                <x-admin.card title="Outros tickets da conta" icon="history">
                    <ul class="space-y-1.5 text-xs">
                        @foreach ($otherTickets as $other)
                            <li class="flex items-center justify-between gap-2">
                                <a href="{{ route('admin.tickets.show', $other) }}" class="rt-link truncate">#{{ $other->id }} {{ $other->subject }}</a>
                                <x-ticket.status :ticket="$other" />
                            </li>
                        @endforeach
                    </ul>
                </x-admin.card>
            @endif
        </div>
    </div>
@endsection
