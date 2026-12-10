@extends('layouts.admin')

@section('title', 'Guildas')

@section('header')
    <x-admin.page-header title="Guildas" :crumbs="['Jogadores' => null]"
        description="Revise nomes, descrições, mensagens do dia e logos. Dá para apagar texto, tirar o logo, travar o perfil, renomear e dissolver." />
@endsection

@section('content')
    @if ($recent->isNotEmpty())
        <x-admin.card :title="'Para revisar · perfis alterados nos últimos '.App\Support\GuildModeration::REVIEW_DAYS.' dias'" icon="eye" flush>
            <ul class="divide-y divide-line">
                @foreach ($recent as $guild)
                    <li class="flex items-start gap-3 p-3">
                        <x-guild.logo :name="$guild->name" :src="$guild->logo" />
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('admin.guilds.show', $guild->id) }}" class="rt-link font-semibold">{{ $guild->name }}</a>
                            <span class="text-[11px] text-muted">· mudou <x-date :value="$guild->changed_at" format="relative" /></span>
                            @if (trim((string) $guild->motd) !== '')
                                <p class="truncate text-[11px] italic">“{{ $guild->motd }}”</p>
                            @endif
                            @if ($guild->description)
                                <p class="line-clamp-2 text-[11px] text-muted">{{ $guild->description }}</p>
                            @endif
                        </div>
                        <x-button variant="secondary" size="sm" icon="shield-alert" :href="route('admin.guilds.show', $guild->id)">Revisar</x-button>
                    </li>
                @endforeach
            </ul>
        </x-admin.card>
    @endif

    <x-admin.card flush>
        <x-slot:toolbar>
            <div class="mr-auto flex flex-wrap gap-1.5">
                <x-admin.chip :href="route('admin.guilds', ['search' => $search ?: null])" :active="! $locked">Todas</x-admin.chip>
                <x-admin.chip :href="route('admin.guilds', ['search' => $search ?: null, 'locked' => 1])" :active="$locked">Perfil travado</x-admin.chip>
            </div>
            <x-search-bar :action="route('admin.guilds')" :value="$search" placeholder="Guilda ou líder" input-class="w-44"
                :keep="['locked' => $locked ? 1 : null, 'sort' => $sort, 'dir' => $dir]" />
        </x-slot:toolbar>

        @if ($guilds->isEmpty())
            <x-admin.empty icon="shield">Nenhuma guilda encontrada.</x-admin.empty>
        @else
            <x-table scroll>
                <thead>
                    <tr>
                        <x-table.sort column="name" :sort="$sort" :direction="$dir">Guilda</x-table.sort>
                        <th>Líder</th>
                        <x-table.sort column="members" :sort="$sort" :direction="$dir" first="desc">Membros</x-table.sort>
                        <x-table.sort column="created" :sort="$sort" :direction="$dir" first="desc">Fundada</x-table.sort>
                        <th>Perfil</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($guilds as $guild)
                        <tr data-href="{{ route('admin.guilds.show', $guild->id) }}" class="cursor-pointer">
                            <td>
                                <span class="flex items-center gap-2">
                                    <x-guild.logo :name="$guild->name" :src="$guild->logo" />
                                    <a href="{{ route('admin.guilds.show', $guild->id) }}" class="rt-link font-semibold">{{ $guild->name }}</a>
                                </span>
                            </td>
                            <td>
                                @if ($guild->leader_name)
                                    <a href="{{ route('admin.players.show', $guild->leader_account) }}" class="rt-link">{{ $guild->leader_name }}</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td><x-number :value="$guild->members" /></td>
                            <td class="whitespace-nowrap text-[11px]"><x-date :value="(int) $guild->creationdata" format="date" empty="—" /></td>
                            <td>
                                @if ($guild->locked_at)
                                    <x-badge variant="warning" soft icon="lock">Travado</x-badge>
                                @else
                                    <span class="text-[11px] text-muted">{{ implode(' · ', $guild->profile_parts) ?: '—' }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
        @if ($guilds->hasPages())
            <x-slot:footer><x-pagination :paginator="$guilds" label="Páginas de guildas" /></x-slot:footer>
        @endif
    </x-admin.card>
@endsection
