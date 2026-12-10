@props(['rows', 'showAccount' => true])
{{--
    Extrato de coins (linhas de App\Support\CoinLedger::query()).

    Props:
    rows: linhas do extrato (paginador ou coleção)
    showAccount: mostra a coluna Conta (false na ficha da própria conta)

    <x-admin.coin-ledger :rows="$ledger" />
    <x-admin.coin-ledger :rows="$ledger" :show-account="false" />
--}}
@if (collect($rows instanceof Illuminate\Contracts\Pagination\Paginator ? $rows->items() : $rows)->isEmpty())
    <x-admin.empty icon="coins">Nenhuma movimentação de coins.</x-admin.empty>
@else
    <x-table scroll {{ $attributes->class('min-w-max') }}>
        <thead>
            <tr>
                <th>Data</th>
                @if ($showAccount)<th>Conta</th>@endif
                <th>Descrição</th>
                <th>Tipo</th>
                <th class="text-right">Valor</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                <tr>
                    <td class="whitespace-nowrap">{{ $row->timestamp ? Illuminate\Support\Carbon::parse($row->timestamp)->format('d/m/Y H:i') : '—' }}</td>
                    @if ($showAccount)
                        <td><a href="{{ route('admin.players.show', ['account' => $row->account_id, 'tab' => 'coins']) }}" class="rt-link">{{ $row->account_name ?? '#'.$row->account_id }}</a></td>
                    @endif
                    <td class="max-w-md">{{ $row->description }}</td>
                    <td class="whitespace-nowrap text-muted">{{ App\Support\CoinLedger::COIN_TYPES[$row->coin_type] ?? $row->coin_type }}</td>
                    <td @class(['whitespace-nowrap text-right font-semibold', 'text-success' => $row->type == 1, 'text-danger' => $row->type != 1])>
                        {{ $row->type == 1 ? '+' : '−' }}{{ number_format($row->amount, 0, ',', '.') }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </x-table>
@endif
