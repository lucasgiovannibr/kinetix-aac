@extends('layouts.app')

@section('title', 'Recovery Key')

@section('content')
    <x-status />

    <x-panel title="Recovery Key" icon="key-round">
        <a href="{{ route('account.manage') }}" class="rt-link mb-3 inline-flex items-center gap-1 text-[11px]"><x-icon name="chevron-left" class="w-3 h-3" />Voltar para Conta</a>

        @if ($key)
            <x-alert type="warning" icon="key-round" title="Anote a sua Recovery Key agora" class="mb-3 text-xs"><p>Ela só aparece desta vez. Guarde em papel ou em um lugar seguro, fora do computador do jogo. A equipe não consegue mostrá-la de novo.</p></x-alert>
            <p class="rk-key" data-copy>{{ $key }}</p>
            <form method="POST" action="{{ route('account.recovery-key.confirm') }}" class="mt-3 flex justify-center" onsubmit="return confirm('Você anotou a Recovery Key? Ela não será mostrada de novo.')">
                @csrf
                <x-button icon="shield-check">Já anotei a minha chave</x-button>
            </form>
        @else
            <p class="mb-3 text-xs">A Recovery Key permite trocar a senha da conta pela página "Perdeu a Conta?", mesmo sem acesso ao e-mail. Cada chave vale uma vez; comprar uma nova substitui a anterior.</p>

            <x-table variant="info" class="mb-3">
                <tbody>
                    <tr><th>Situação</th>
                        <td>
                            @if ($row && ! $row->used_at)<span class="font-semibold text-[var(--color-success)]">Ativa</span> <span class="text-[var(--text-muted)]">(desde {{ \Illuminate\Support\Carbon::parse($row->created_at)->format('d/m/Y') }})</span>
                            @elseif ($row)<span class="text-[var(--text-muted)]">Usada em {{ \Illuminate\Support\Carbon::parse($row->used_at)->format('d/m/Y') }}</span>
                            @else <span class="text-[var(--text-muted)]">Nenhuma</span>
                            @endif
                        </td>
                    </tr>
                    @if ($product)<tr><th>Preço</th><td>{{ \App\Support\Shop::money($product['price']) }}</td></tr>@endif
                </tbody>
            </x-table>

            @if ($pending)
                <p class="mb-3 text-center text-[11px] text-[var(--text-muted)]">Há uma compra aguardando confirmação do pagamento (<a href="{{ route('shop.done', $pending) }}" class="rt-link">pedido #{{ $pending->id }}</a>). A chave aparece aqui assim que o pagamento for confirmado.</p>
            @endif

            <div class="flex justify-center gap-2">
                @if ($product)
                    <x-button icon="key-round" :href="route('shop.review', $product['id'])">{{ $row && ! $row->used_at ? 'Comprar Nova Recovery Key' : 'Comprar Recovery Key' }}</x-button>
                @else
                    <p class="text-xs text-[var(--text-muted)]">A venda de Recovery Keys não está disponível.</p>
                @endif
            </div>
        @endif
    </x-panel>
@endsection
