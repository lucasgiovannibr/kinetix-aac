@props(['auction'])
{{--
    Botão de cancelar um leilão da própria conta, com a confirmação certa para a taxa.
    Só mostre quando BazaarCancellation::allowed($auction) e o leilão for de quem está vendo.

    <x-bazaar.cancel :auction="$a" />
--}}
<form method="POST" action="{{ route('bazaar.cancel', $auction->id) }}" data-confirm="{{ \App\Support\BazaarCancellation::refundsFee($auction) ? 'Cancelar este leilão? A taxa será devolvida.' : 'Cancelar este leilão? A taxa não será devolvida.' }}" {{ $attributes }}>
    @csrf
    <x-button variant="danger" size="sm" icon="circle-x">Cancelar Leilão</x-button>
</form>
