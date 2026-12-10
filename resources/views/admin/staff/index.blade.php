@extends('layouts.admin')

@section('title', 'Equipe')

@section('header')
    <x-admin.page-header title="Equipe" :crumbs="['Sistema' => null]" description="Quem tem acesso ao painel e o que cada cargo pode fazer.">
        <x-slot:meta><x-admin.meta icon="users"><strong>{{ $members->count() }}</strong> membros</x-admin.meta></x-slot:meta>
    </x-admin.page-header>
@endsection

@section('content')
    <div class="grid grid-cols-1 gap-4 xl:grid-cols-[2fr_1fr]">
        <x-admin.card title="Membros" icon="shield-user" flush>
            <x-table scroll class="min-w-max">
                <thead>
                    <tr>
                        <th>Conta</th>
                        <th>Cargo</th>
                        @if ($multiWorld)<th>Mundos</th>@endif
                        <th>Desde</th>
                        <th class="text-right">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($members as $member)
                        <tr>
                            <td>
                                <span class="font-semibold">{{ $accounts[$member->account_id] ?? '#'.$member->account_id }}</span>
                                @if ($member->account_id === $selfId)<x-badge variant="info" soft class="ml-1">Você</x-badge>@endif
                                @if ($member->added_by)<span class="block text-[10px] text-muted">Adicionado por {{ $accounts[$member->added_by] ?? '#'.$member->added_by }}</span>@endif
                            </td>
                            <td><x-badge :variant="$member->role->value === 'admin' ? 'gold' : 'neutral'" soft>{{ $member->role->label() }}</x-badge></td>
                            @if ($multiWorld)<td>{{ $member->worldsLabel() }}</td>@endif
                            <td class="whitespace-nowrap">{{ $member->created_at?->setTimezone(config('app.timezone'))->format('d/m/Y') }}</td>
                            <td class="whitespace-nowrap text-right">
                                @if ($member->account_id !== $selfId)
                                    <x-button size="sm" :href="route('admin.staff.edit', $member)" icon="pencil">Editar</x-button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        </x-admin.card>

        <x-admin.card title="Adicionar à equipe" icon="user-plus" class="self-start">
            <form method="POST" action="{{ route('admin.staff.store') }}" class="space-y-3">
                @csrf
                <x-field name="account" label="Conta" icon="user" maxlength="255" mark="required" required
                    hint="Número, nome ou e-mail exatos da conta." />
                <x-admin.staff-role-fields :roles="$roles" :worlds="$worlds" :multi-world="$multiWorld" />
                <x-button variant="success" icon="user-plus" block>Adicionar</x-button>
            </form>
        </x-admin.card>
    </div>

    <x-admin.card title="O que cada cargo pode fazer" icon="list-checks" flush>
        <x-table scroll class="min-w-max">
            <thead>
                <tr>
                    <th>Permissão</th>
                    @foreach ($roles as $label)<th class="text-center">{{ $label }}</th>@endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($matrix as $row)
                    <tr>
                        <td>
                            {{ $row['label'] }}
                            @if ($row['worldScoped'] && $multiWorld)<span class="text-[10px] text-muted">(por mundo)</span>@endif
                        </td>
                        @foreach ($row['grants'] as $granted)
                            <td class="text-center">
                                @if ($granted)
                                    <x-icon name="check" class="mx-auto h-3.5 w-3.5 text-success" aria-label="Sim" />
                                @else
                                    <span class="text-muted" aria-label="Não">—</span>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </x-table>
        <x-slot:footer><p class="mr-auto text-[11px] text-muted">O cargo do site é separado do cargo dos personagens no jogo: ser GM no jogo não dá acesso ao painel.</p></x-slot:footer>
    </x-admin.card>
@endsection
