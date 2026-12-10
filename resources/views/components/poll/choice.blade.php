@props(['option', 'input' => 'radio', 'name' => 'option', 'checked' => false, 'card' => false])
{{--
    Uma opção para votar (rádio ou caixa de marcar), com a descrição curta. Com card, vira cartão com a imagem em cima
    (enquetes com imagens); sem card, linha simples.

    Props:
    option: PollOption
    input: radio | checkbox
    name: nome do campo (option para rádio, options[] para caixas)
    checked: já marcada (voto atual)
    card: cartão com imagem

    <x-poll.choice :option="$o" :checked="$mine" card />
    <x-poll.choice :option="$o" input="checkbox" name="options[]" />
--}}
<label {{ $attributes->class(['tk-cat flex gap-2', 'rt-poll-card' => $card, 'items-center' => ! $card]) }}>
    @if ($card)
        <span class="rt-poll-card-image">
            @if ($option->imageUrl())
                <img src="{{ $option->imageUrl() }}" alt="{{ $option->text }}" loading="lazy">
            @else
                <x-icon name="image" class="h-6 w-6 opacity-40" />
            @endif
        </span>
    @endif
    <span class="flex items-start gap-2">
        <input type="{{ $input }}" name="{{ $name }}" value="{{ $option->id }}" @checked($checked) class="mt-0.5 shrink-0" @if ($input === 'radio') required @endif>
        <span class="min-w-0">
            <span class="block text-xs font-semibold">{{ $option->text }}</span>
            @if ($option->description)<span class="block text-[11px] text-muted">{{ $option->description }}</span>@endif
        </span>
    </span>
</label>
