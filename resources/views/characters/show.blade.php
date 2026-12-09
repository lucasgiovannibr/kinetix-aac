@extends('layouts.app')

@section('title', $character ? $character->name : 'Personagens')

@section('content')
    <x-panel title="Buscar Personagem" icon="search">
        <form method="GET" action="{{ route('characters') }}" class="flex gap-2">
            <x-input name="name" :value="$name" maxlength="30" placeholder="Nome do personagem" aria-label="Nome do personagem" class="flex-1 min-w-0 py-1.5 px-3" />
            <x-button class="px-4">Buscar</x-button>
        </form>
    </x-panel>

    @if ($name !== '' && ! $character)
        <x-panel title="Informações do Personagem" icon="user">
            <p class="py-4 text-center text-xs">O personagem <strong>{{ $name }}</strong> não existe.</p>
        </x-panel>
    @elseif ($character)
        <x-panel title="Informações do Personagem" icon="user">
            <x-table variant="info">
                <tbody>
                    <tr><th>Nome:</th><td>{{ $character->name }}</td></tr>
                    @if ($title)<tr><th>Título:</th><td>{{ $title }}</td></tr>@endif
                    <tr><th>Sexo:</th><td>{{ (int) $character->sex === 0 ? 'Female' : 'Male' }}</td></tr>
                    <tr><th>Vocação:</th><td>{{ $character->vocation_name }}</td></tr>
                    <tr><th>Nível:</th><td class="font-bold">{{ $character->level }}</td></tr>
                    <tr><th>Mundo:</th><td>{{ config('ot.client.world_name') }}</td></tr>
                    @if ($town)<tr><th>Residência:</th><td>{{ $town }}</td></tr>@endif
                    @if ($house)<tr><th>Casa:</th><td>{{ $house }}</td></tr>@endif
                    @if ($guild)
                        <tr><th>Guilda:</th><td>{{ $guild->rank }} da <a href="{{ route('guilds', ['name' => $guild->guild]) }}" class="rt-link">{{ $guild->guild }}</a>@if ($guild->nick) ({{ $guild->nick }})@endif</td></tr>
                    @endif
                    <tr><th>Último Login:</th><td>{{ $character->lastlogin ? $date($character->lastlogin) : 'Nunca entrou' }}</td></tr>
                    @if (trim($character->comment) !== '')<tr><th>Comentário:</th><td class="whitespace-pre-line break-words">{{ $character->comment }}</td></tr>@endif
                    <tr><th>Status da Conta:</th><td>@if ($vip)<span class="font-semibold text-success">Conta VIP</span>@else Conta Gratuita @endif</td></tr>
                </tbody>
            </x-table>
        </x-panel>

        @if ($deaths->isNotEmpty())
            <x-panel title="Mortes do Personagem" icon="skull">
                <x-table>
                    <thead><tr><th class="w-44">Data</th><th>Descrição</th></tr></thead>
                    <tbody>
                        @foreach ($deaths as $d)
                            <tr>
                                <td class="whitespace-nowrap text-muted">{{ $date($d->time) }}</td>
                                <td>
                                    Morto no level <strong>{{ $d->level }}</strong> por
                                    @if ($d->is_player)<a href="{{ route('characters', ['name' => $d->killed_by]) }}" class="rt-link">{{ $d->killed_by }}</a>@else{{ $d->killed_by }}@endif
                                    @if ($d->mostdamage_by && $d->mostdamage_by !== $d->killed_by)
                                        (maior dano por @if ($d->mostdamage_is_player)<a href="{{ route('characters', ['name' => $d->mostdamage_by]) }}" class="rt-link">{{ $d->mostdamage_by }}</a>@else{{ $d->mostdamage_by }}@endif)
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            </x-panel>
        @endif

        @if ($displayedAchievements)
            <x-panel title="Conquistas Exibidas" icon="trophy">
                <div class="space-y-2">
                    @foreach ($displayedAchievements as $achievement)
                        <x-card compact class="flex items-start gap-2">
                            <span class="flex shrink-0 pt-0.5" title="Grau {{ $achievement['grade'] }}">
                                @for ($i = 0; $i < $achievement['grade']; $i++)<x-icon name="star" class="w-4 h-4 fill-current text-coin" />@endfor
                            </span>
                            <span class="text-xs">
                                <strong class="block">{{ $achievement['name'] }}</strong>
                                @if ($achievement['description'])<span class="text-muted">{{ $achievement['description'] }}</span>@endif
                            </span>
                        </x-card>
                    @endforeach
                </div>
            </x-panel>
        @endif

        @if ($accountBadges && ! $hideAccount)
            <x-panel title="Badges da Conta" icon="award">
                <x-card compact class="flex flex-wrap justify-center gap-1.5">
                    @foreach ($accountBadges as [$badgeName, , , $badgeHint])
                        <x-badge variant="gold" soft pill icon="award" title="{{ $badgeHint }}">{{ $badgeName }}</x-badge>
                    @endforeach
                </x-card>
            </x-panel>
        @endif

        @if ($account && ! $hideAccount)
            <x-panel title="Informações da Conta" icon="user">
                <x-table variant="info">
                    <tbody>
                        @if ($loyaltyTitle)<tr><th>Título de Lealdade:</th><td>{{ $loyaltyTitle }}</td></tr>@endif
                        <tr><th>Pontos de Conquista:</th><td>{{ number_format($achievementPoints, 0, ',', '.') }}</td></tr>
                        <tr><th>Criado em:</th><td>{{ $account->creation ? $date($account->creation) : '—' }}</td></tr>
                    </tbody>
                </x-table>
            </x-panel>
        @endif

        @unless ($hideAccount)
        <x-panel title="Personagens nesta Conta" icon="users">
            <x-table scroll>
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
                                    @if (in_array($p->id, $online, true))<span class="ml-1 inline-block size-1.5 rounded-full bg-success align-middle" title="Online"></span>@endif
                                </td>
                                <td>{{ $p->vocation === 0 ? 'None' : $p->vocation_name }}</td>
                                <td class="text-center">{{ $p->level }}</td>
                                <td>{{ config('ot.client.world_name') }}</td>
                                <td class="text-center">
                                    @if ($current)
                                        <span class="text-[10px] italic text-muted">vendo</span>
                                    @else
                                        <a href="{{ route('characters', ['name' => $p->name]) }}" class="chr-view">Ver</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
        </x-panel>
        @endunless
    @endif
@endsection
