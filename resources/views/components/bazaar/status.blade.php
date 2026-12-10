@props(['status'])
{{--
    Situação de um leilão do Char Bazaar (character_auctions.status, ver App\Support\Bazaar::STATUS_LABELS).

    Props:
    status: número da situação (0 a 5)

    <x-bazaar.status :status="$auction->status" />
--}}
@php
    $variant = [0 => 'info', 1 => 'success', 2 => 'warning', 3 => 'neutral', 4 => 'danger', 5 => 'danger'][(int) $status] ?? 'neutral';
@endphp
<x-badge :variant="$variant" soft {{ $attributes }}>{{ App\Support\Bazaar::STATUS_LABELS[(int) $status] ?? 'Desconhecido' }}</x-badge>
