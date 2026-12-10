@props(['label' => null])
{{--
    Props:
    label: nome da lista para leitor de tela (opcional)

    Linha do tempo vertical: eventos ligados por uma linha, do mais recente ao mais antigo (ou na ordem passada).
    Cada evento é um <x-timeline.item>.

    <x-timeline label="Histórico">
        <x-timeline.item title="Banida por 7 dias" icon="gavel" variant="danger" :date="$ban->created_at" by="Admin">Uso de bot.</x-timeline.item>
        <x-timeline.item title="Advertência" icon="triangle-alert" variant="warning" :date="$warn->created_at" />
    </x-timeline>
--}}
<ol {{ $attributes->class('rt-timeline') }} @if ($label) aria-label="{{ $label }}" @endif>
    {{ $slot }}
</ol>
