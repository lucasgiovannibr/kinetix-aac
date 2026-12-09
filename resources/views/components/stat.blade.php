@props(['label'])
{{-- Número em destaque com legenda (saldo, membros, líder...). Ex.: <x-stat label="Membros">{{ $count }}</x-stat> --}}
<x-card compact {{ $attributes }}>
    <p class="text-[10px] text-[var(--text-muted)]">{{ $label }}</p>
    <p class="text-sm font-bold truncate">{{ $slot }}</p>
</x-card>
