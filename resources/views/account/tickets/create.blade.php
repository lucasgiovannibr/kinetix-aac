@extends('layouts.app')

@section('title', 'Criar Ticket de Suporte')

@section('content')
    <x-panel title="Criar Ticket de Suporte" icon="ticket">
        <x-slot:actions>
            <x-button size="sm" :href="route('support')">Voltar para Tickets</x-button>
        </x-slot:actions>

        <p class="mb-3 text-xs">Por favor, descreva seu problema em detalhes. Nossa equipe de suporte responderá o mais rápido possível.</p>

        @if ($atLimit)
            <x-alert type="warning" class="mb-3">Você já tem {{ $maxOpen }} tickets em andamento. Aguarde a resposta ou feche um deles antes de abrir outro.</x-alert>
        @endif

        <form method="POST" action="{{ route('account.tickets.store') }}" enctype="multipart/form-data" class="space-y-4" data-ticket-form>
            @csrf

            <fieldset>
                <x-form.label mark="required">Categoria</x-form.label>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2">
                    @foreach (\App\Models\Ticket::CATEGORY_INFO as $key => [$label, $desc])
                        <x-form.choice name="category" :value="$key" :title="$label" :description="$desc" :checked="$category === $key" />
                    @endforeach
                </div>
                <x-form.error name="category" />
                <p class="mt-2 text-[10px] text-muted">
                    Quer ser tutor? <a href="{{ route('account.tutor') }}" class="rt-link">Candidate-se aqui</a>.
                    Faz live do servidor? <a href="{{ route('account.twitch') }}" class="rt-link">Programa de parceiros da Twitch</a>.
                </p>
            </fieldset>

            <x-support.known-issues :issues="$knownIssues" by-category />

            @foreach (\App\Models\Ticket::CATEGORY_HELP as $key => $help)
                <x-alert type="info" icon="lightbulb" data-show-for="{{ $key }}">
                    {{ $help[0] }}
                    @isset($help[1])<a href="{{ route($help[1], $help[3] ?? []) }}" class="rt-link font-semibold">{{ $help[2] }}</a>@endisset
                </x-alert>
            @endforeach

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2" data-show-for="report">
                <x-field name="reported_name" label="Personagem denunciado" icon="user-x" mark="required" maxlength="30" required
                    placeholder="Nome exato do personagem" hint="A equipe não informa a punição aplicada." />
                <x-form-select name="violation" label="Tipo de violação" icon="gavel" mark="required" required
                    :options="\App\Models\Ticket::VIOLATIONS" placeholder="Selecione..." />
                <x-field name="occurred_at" type="datetime-local" label="Quando aconteceu" icon="calendar-clock" mark="required" required
                    :max="now()->format('Y-m-d\TH:i')" hint="Data e hora aproximadas (horário de Brasília)." />
            </div>

            <div class="grid grid-cols-1 gap-3" data-show-for="bug map">
                <x-field name="location" label="Local no jogo" icon="map-pin" maxlength="120"
                    placeholder="Cidade, hunt ou coordenada (ex.: 32369, 32241, 7)" hint="Obrigatório em Erro no Mapa." />
                <x-textarea name="steps" label="Como reproduzir" mark="optional" rows="3" maxlength="1000"
                    placeholder="1. Fui até... 2. Usei... 3. Aconteceu..." />
            </div>

            <div data-show-for="payment">
                @if ($orders->isEmpty())
                    <x-alert type="info">Nenhum pedido encontrado na sua conta. Descreva o pagamento na mensagem (data, valor e forma de pagamento).</x-alert>
                @else
                    <x-form-select name="shop_order_id" label="Pedido" icon="receipt" mark="optional" :options="$orders->all()"
                        placeholder="Selecione o pedido..." hint="Escolher o pedido agiliza a conferência." />
                @endif
            </div>

            <div data-show-for="appeal">
                @if ($punishments['ban'])
                    <x-alert type="warning" title="Punição em vigor">
                        {{ $punishments['ban']->reason }} — desde <x-date :value="$punishments['ban']->banned_at" />,
                        {{ $punishments['ban']->until ? 'até '.$punishments['ban']->until->format('d/m/Y H:i') : 'permanente' }}.
                    </x-alert>
                @elseif ($punishments['history']->isNotEmpty())
                    <x-alert type="info">Sua conta não tem punição em vigor. A última foi em <x-date :value="$punishments['history']->first()->banned_at" format="date" />: {{ $punishments['history']->first()->reason }}.</x-alert>
                @else
                    <x-alert type="info">Sua conta não tem punições registradas. Se um personagem foi punido no jogo, informe o nome e a data na mensagem.</x-alert>
                @endif
                <p class="mt-1 text-[10px] text-muted">Explique com educação por que a punição deve ser revista. Contestações ofensivas são fechadas sem resposta.</p>
            </div>

            <x-form-select name="character_name" label="Vincular a Personagem" :mark="$characters->isNotEmpty() ? 'required' : null"
                :options="$characters->all()" placeholder="Selecione um personagem..." :required="$characters->isNotEmpty()"
                hint="Vincular um personagem nos ajuda a atendê-lo mais rápido." />

            <x-field name="subject" label="Título" mark="required" minlength="4" maxlength="78" placeholder="Breve descrição do seu problema" required data-count="#subject-count">
                <x-slot:hint><span class="flex justify-between"><span>Mínimo 4 caracteres</span><span id="subject-count">0/78</span></span></x-slot:hint>
            </x-field>

            <x-textarea name="body" label="Mensagem" mark="required" rows="9" minlength="10" maxlength="5000" placeholder="Descreva o que aconteceu, quando (data e hora) e onde no jogo." required
                hint="Mínimo 10 caracteres. Nunca informe sua senha à equipe." />

            <x-ticket.attach />

            <div class="flex items-center justify-end gap-3 border-t border-line pt-3">
                <a href="{{ route('support') }}" class="text-xs hover:underline">Cancelar</a>
                <x-button icon="arrow-right">Enviar Ticket</x-button>
            </div>
        </form>
    </x-panel>
@endsection
