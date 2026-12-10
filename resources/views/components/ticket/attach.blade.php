@props(['max' => \App\Models\Ticket::MAX_FILES])
{{--
    Escolha de imagens para anexar a uma mensagem de ticket: um <x-file-input> com as regras do ticket.
    O formulário precisa de enctype="multipart/form-data".

    Props:
    max: número máximo de imagens (padrão Ticket::MAX_FILES)

    <x-ticket.attach />
--}}
<x-file-input name="attachments[]" label="Anexos" mark="optional" accept="image/jpeg,image/png,image/gif,image/webp" :max="$max" :max-kb="2048"
    button="Anexar Imagem" icon="image-plus" preview :hint="'Até '.$max.' imagens (JPEG, PNG, GIF, WebP). Máximo 2MB cada.'" {{ $attributes }} />
