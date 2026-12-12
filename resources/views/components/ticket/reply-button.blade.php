@props(['reply', 'text', 'target'])
{{--
    Botão de mensagem pronta: põe o texto na caixa de resposta e anota qual foi usada no campo escondido reply_id.

    Props:
    reply: App\Models\TicketReply
    text: texto já com os dados do ticket (TicketReply::textFor)
    target: seletor da caixa de resposta

    <x-ticket.reply-button :reply="$reply" :text="$text" target="#ticket-reply-body" />
--}}
<x-button type="button" variant="secondary" size="sm" :data-fill-target="$target" :data-fill-text="$text" :data-fill-id="$reply->id"
    data-fill-id-target="#ticket-reply-id" :data-tooltip="Str::limit($text, 160)" {{ $attributes }}>{{ $reply->title }}</x-button>
