@props(['ticket', 'action'])
{{--
    Avaliação do atendimento num ticket fechado: o formulário (nota de 1 a 5 e comentário), quando o jogador
    ainda pode avaliar, ou a nota que ele já deu. Sem nada a mostrar, não renderiza.

    Props:
    ticket: App\Models\Ticket
    action: URL que recebe a avaliação (POST rating, rating_comment)

    <x-ticket.rating :ticket="$ticket" :action="route('account.tickets.rate', $ticket)" />
--}}
@if ($ticket->rating !== null)
    <x-card {{ $attributes->class('text-center') }}>
        <p class="mb-1 text-xs font-semibold">Sua avaliação do atendimento</p>
        <x-ticket.stars :value="$ticket->rating" />
    </x-card>
@elseif ($ticket->canBeRated())
    <x-card as="form" method="POST" :action="$action" {{ $attributes->class('space-y-3') }}>
        @csrf
        <div>
            <x-form.label mark="required">Como foi o atendimento?</x-form.label>
            <div class="grid grid-cols-5 gap-1.5">
                @foreach ([1 => 'Péssimo', 2 => 'Ruim', 3 => 'Regular', 4 => 'Bom', 5 => 'Ótimo'] as $value => $label)
                    <x-form.choice name="rating" :value="$value" icon="star" :title="(string) $value" :description="$label" />
                @endforeach
            </div>
            <x-form.error name="rating" />
        </div>
        <x-textarea name="rating_comment" label="Comentário" mark="optional" rows="2" maxlength="500" placeholder="O que podemos melhorar?" />
        <div class="flex justify-end"><x-button size="sm" icon="send">Enviar avaliação</x-button></div>
    </x-card>
@endif
