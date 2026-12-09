@props(['href'])
{{-- Botão "Voltar para ..." do topo das páginas internas. Ex.: <x-back-link :href="route('account')" class="mb-3">Voltar para Conta</x-back-link> --}}
<x-button :href="$href" size="sm" icon="chevron-left" {{ $attributes }}>{{ $slot }}</x-button>
