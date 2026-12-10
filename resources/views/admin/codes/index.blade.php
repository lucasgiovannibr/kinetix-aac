@extends('layouts.admin')

@section('title', 'Códigos de resgate')

@section('header')
    <x-admin.page-header title="Códigos de resgate" :crumbs="['Financeiro' => null]" description="Códigos que dão dias de VIP e/ou coins. O jogador usa em Minha conta › Game Code.">
        <x-slot:meta>
            <x-admin.meta icon="ticket"><strong>{{ number_format($codes->total(), 0, ',', '.') }}</strong> códigos nesta lista</x-admin.meta>
            <x-admin.meta icon="check-check"><strong>{{ number_format($redemptions, 0, ',', '.') }}</strong> resgates no total</x-admin.meta>
        </x-slot:meta>
    </x-admin.page-header>
@endsection

@section('content')
    @if ($created)
        <x-alert type="success" icon="ticket" title="Anote os códigos criados">
            <ul class="mt-1 grid grid-cols-1 gap-1 font-mono sm:grid-cols-2 lg:grid-cols-3" id="created-codes">
                @foreach ($created as $c)<li>{{ $c }}</li>@endforeach
            </ul>
            <x-button variant="secondary" size="sm" icon="copy" type="button" data-copy="#created-codes" class="mt-2">Copiar todos</x-button>
        </x-alert>
    @endif

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-[2fr_1fr]">
        <x-admin.card flush class="min-w-0">
            <x-slot:actions>
                <div class="mr-auto flex flex-wrap gap-1.5">
                    <x-admin.chip :href="route('admin.codes', ['search' => $search])" :active="$filter === ''">Todos</x-admin.chip>
                    @foreach ($filters as $key => $label)
                        <x-admin.chip :href="route('admin.codes', ['status' => $key, 'search' => $search])" :active="$filter === $key">{{ $label }}</x-admin.chip>
                    @endforeach
                </div>
                <x-admin.search :action="route('admin.codes')" :value="$search" placeholder="Código ou anotação" :keep="['status' => $filter]" />
            </x-slot:actions>

            @if ($codes->isEmpty())
                <x-admin.empty icon="ticket">Nenhum código encontrado.</x-admin.empty>
            @else
                <x-table scroll class="min-w-max">
                    <thead><tr><th>Código</th><th>Prêmio</th><th class="text-right">Usos</th><th>Expira</th><th>Situação</th></tr></thead>
                    <tbody>
                        @foreach ($codes as $code)
                            <tr data-href="{{ route('admin.codes.show', $code) }}" class="cursor-pointer">
                                <td>
                                    <a href="{{ route('admin.codes.show', $code) }}" class="rt-link font-mono font-semibold">{{ $code->code }}</a>
                                    @if ($code->note)<span class="block text-[10px] text-muted">{{ $code->note }}</span>@endif
                                </td>
                                <td>{{ $code->describe() }}</td>
                                <td class="whitespace-nowrap text-right">{{ $code->uses }} / {{ $code->max_uses }}</td>
                                <td class="whitespace-nowrap">{{ $code->expires_at?->setTimezone(config('app.timezone'))->format('d/m/Y') ?? 'Nunca' }}</td>
                                <td><x-badge :variant="$code->statusVariant()" soft>{{ $code->statusLabel() }}</x-badge></td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            @endif
            @if ($codes->hasPages())
                <x-slot:footer><x-pagination :paginator="$codes" label="códigos" /></x-slot:footer>
            @endif
        </x-admin.card>

        <x-admin.card title="Criar códigos" icon="plus" class="self-start">
            <form method="POST" action="{{ route('admin.codes.store') }}" class="space-y-3">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <x-field name="vip_days" type="number" label="Dias de VIP" value="0" min="0" max="3650" />
                    <x-field name="coins" type="number" label="Coins" value="0" min="0" max="1000000" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <x-field name="count" type="number" label="Quantos códigos" value="1" min="1" max="100" mark="required" required />
                    <x-field name="max_uses" type="number" label="Usos por código" value="1" min="1" max="100000" mark="required" required hint="Contas diferentes." />
                </div>
                <x-field name="expires_at" type="date" label="Válido até" mark="optional" hint="Vazio = não expira." />
                <x-field name="note" label="Anotação" maxlength="255" mark="optional" hint="Só a equipe vê. Ex.: sorteio do Discord." />
                <x-button variant="success" icon="plus" block>Criar</x-button>
            </form>
        </x-admin.card>
    </div>
@endsection
