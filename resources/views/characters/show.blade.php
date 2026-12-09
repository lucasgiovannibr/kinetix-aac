@extends('layouts.app')

@section('title', $character ? $character->name : 'Personagens')

@section('content')
    <x-panel title="Buscar Personagem" icon="search">
        <form method="GET" action="{{ route('characters') }}" class="flex gap-2">
            <input type="text" name="name" value="{{ $name }}" maxlength="30" placeholder="Nome do personagem" aria-label="Nome do personagem"
                   class="flex-1 min-w-0 rounded-md border border-[var(--box-inner-border)] bg-[#f4ecd8] px-3 py-1.5 text-xs shadow-[inset_0_1px_2px_#0002] focus:outline-none focus:border-[var(--color-primary)]">
            <x-button class="px-4">Buscar</x-button>
        </form>
    </x-panel>

    @if ($name !== '' && ! $character)
        <x-panel title="Informações do Personagem" icon="user">
            <p class="py-4 text-center text-xs">O personagem <strong>{{ $name }}</strong> não existe.</p>
        </x-panel>
    @elseif ($character)
        <x-panel title="Informações do Personagem" icon="user">
            <table class="chr-table">
                <tbody>
                    <tr><th>Nome:</th><td>{{ $character->name }}</td></tr>
                    <tr><th>Sexo:</th><td>{{ (int) $character->sex === 0 ? 'Female' : 'Male' }}</td></tr>
                    <tr><th>Vocação:</th><td>{{ $character->vocation_name }}</td></tr>
                    <tr><th>Nível:</th><td class="font-bold">{{ $character->level }}</td></tr>
                    <tr><th>Mundo:</th><td>{{ config('ot.client.world_name') }}</td></tr>
                    @if ($town)<tr><th>Residência:</th><td>{{ $town }}</td></tr>@endif
                    @if ($house)<tr><th>Casa:</th><td>{{ $house }}</td></tr>@endif
                    @if ($guild)
                        <tr><th>Guilda:</th><td>{{ $guild->rank }} da <a href="/guilds?name={{ rawurlencode($guild->guild) }}" class="rt-link">{{ $guild->guild }}</a>@if ($guild->nick) ({{ $guild->nick }})@endif</td></tr>
                    @endif
                    <tr><th>Último Login:</th><td>{{ $character->lastlogin ? $date($character->lastlogin) : 'Nunca entrou' }}</td></tr>
                    @if (trim($character->comment) !== '')<tr><th>Comentário:</th><td class="whitespace-pre-line break-words">{{ $character->comment }}</td></tr>@endif
                    <tr><th>Status da Conta:</th><td>@if ($vip)<span class="font-semibold text-[var(--color-success)]">Conta VIP</span>@else Conta Gratuita @endif</td></tr>
                </tbody>
            </table>
        </x-panel>

        @if ($deaths->isNotEmpty())
            <x-panel title="Mortes Recentes" icon="skull">
                <table class="chr-table">
                    <tbody>
                        @foreach ($deaths as $d)
                            <tr>
                                <th class="whitespace-nowrap">{{ $date($d->time) }}</th>
                                <td>
                                    Morreu no nível {{ $d->level }} para
                                    @if ($d->is_player)<a href="{{ route('characters', ['name' => $d->killed_by]) }}" class="rt-link">{{ $d->killed_by }}</a>@else{{ $d->killed_by }}@endif@if ($d->mostdamage_by && $d->mostdamage_by !== $d->killed_by) e
                                    @if ($d->mostdamage_is_player)<a href="{{ route('characters', ['name' => $d->mostdamage_by]) }}" class="rt-link">{{ $d->mostdamage_by }}</a>@else{{ $d->mostdamage_by }}@endif@endif.
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </x-panel>
        @endif

        @if ($account)
            <x-panel title="Informações da Conta" icon="user">
                <table class="chr-table">
                    <tbody>
                        <tr><th>Criado em:</th><td>{{ $account->creation ? $date($account->creation) : '—' }}</td></tr>
                        @php $accountBadges = \App\Support\AccountBadges::visible($account); @endphp
                        @if ($accountBadges)
                            <tr><th>Badges da Conta:</th><td><span class="flex flex-wrap gap-1">@foreach ($accountBadges as $id)<span class="bd-chip" title="{{ \App\Support\AccountBadges::BADGES[$id][3] }}"><x-icon name="award" class="w-3 h-3" />{{ \App\Support\AccountBadges::BADGES[$id][0] }}</span>@endforeach</span></td></tr>
                        @endif
                    </tbody>
                </table>
            </x-panel>
        @endif

        <x-panel title="Personagens nesta Conta" icon="users">
            <div class="overflow-x-auto">
                <table class="chr-list">
                    <thead><tr><th>Nome</th><th>Vocação</th><th class="text-center">Nível</th><th>Mundo</th><th class="w-14"></th></tr></thead>
                    <tbody>
                        @foreach ($others as $p)
                            @php
                                $current = $p->id === $character->id;
                            @endphp
                            <tr>
                                <td>
                                    @if ($current)
                                        <span class="font-bold">{{ $p->name }}</span>
                                    @else
                                        <a href="{{ route('characters', ['name' => $p->name]) }}" class="rt-link">{{ $p->name }}</a>
                                    @endif
                                    @if (in_array($p->id, $online, true))<span class="ml-1 inline-block size-1.5 rounded-full bg-[var(--color-success)] align-middle" title="Online"></span>@endif
                                </td>
                                <td>{{ $p->vocation === 0 ? 'None' : $p->vocation_name }}</td>
                                <td class="text-center">{{ $p->level }}</td>
                                <td>{{ config('ot.client.world_name') }}</td>
                                <td class="text-center">
                                    @if ($current)
                                        <span class="text-[10px] italic text-[var(--text-muted)]">vendo</span>
                                    @else
                                        <a href="{{ route('characters', ['name' => $p->name]) }}" class="chr-view">Ver</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-panel>
    @endif
@endsection
