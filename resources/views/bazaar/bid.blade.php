@extends('layouts.app')

@section('title', 'Confirmar Lance')

@php
    $a = $auction;
    $n = fn ($v) => number_format((int) $v, 0, ',', '.');
    $world = config('ot.client.world_name');
@endphp

@section('content')
    <x-panel title="Confirmar Lance" icon="coins">
        <div class="mx-auto max-w-2xl py-2">
            <x-back-link :href="route('bazaar.show', $a->id)" class="mb-4">Detalhes do Leilão</x-back-link>

            <div class="mb-5 flex items-center gap-3">
                <span class="grid size-12 shrink-0 place-items-center rounded-lg border border-line bg-surface text-link"><x-icon name="shield-check" class="w-6 h-6" /></span>
                <div>
                    <h1 class="text-2xl font-bold leading-tight text-link">Revise seu lance</h1>
                    <p class="text-xs text-muted">Confira o personagem e seu lance máximo antes de confirmar.</p>
                </div>
            </div>

            <div class="overflow-hidden rounded-xl border border-line">
                <div class="bg-surface px-4 py-6 text-center">
                    <p class="text-[10px] uppercase tracking-[.15em] text-muted">Lance máximo</p>
                    <p class="my-1 inline-flex items-center gap-2 text-4xl font-bold text-link">{{ $n($amount) }}<x-coin :size="24" /></p>
                    <p class="text-[10px] uppercase tracking-[.15em] text-muted">Coins transferíveis</p>
                </div>
                <div class="border-t border-line px-4 py-4 text-xs">
                    <p class="text-[10px] uppercase tracking-[.12em] text-muted">Personagem</p>
                    <a href="{{ route('characters', ['name' => $a->name]) }}" class="text-sm font-semibold rt-link">{{ $a->name }}</a>
                    <dl class="mt-4 grid grid-cols-3 gap-3">
                        @foreach (['Nível' => $a->level, 'Vocação' => $a->vocation_name, 'Mundo' => $world] as $label => $value)
                            <div>
                                <dt class="text-[10px] uppercase tracking-[.12em] text-muted">{{ $label }}</dt>
                                <dd class="text-sm font-semibold">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            </div>

            <x-alert type="warning" class="mt-4 text-[11px]">
                A reserva de <strong>{{ $n($reserve) }} coins</strong> (10% do lance máximo, mínimo {{ config('ot.bazaar.reserve_minimum') }}) será descontada do seu saldo como depósito. Se outro jogador fizer um lance maior, o depósito será devolvido à sua conta. Se você vencer, paga só o necessário para ficar na frente, até esse limite.
                <strong>Lances não podem ser cancelados.</strong>
            </x-alert>

            <form method="POST" action="{{ route('bazaar.bid.store', $a->id) }}" class="mt-4 flex gap-2">
                @csrf
                <input type="hidden" name="amount" value="{{ $amount }}">
                <x-button size="sm" icon="gavel">Confirmar e enviar lance</x-button>
                <x-button size="sm" variant="secondary" :href="route('bazaar.show', $a->id)">Voltar</x-button>
            </form>
        </div>
    </x-panel>
@endsection
