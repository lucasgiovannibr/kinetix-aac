@extends('layouts.admin')

@section('title', $guild->name)

@section('header')
    <x-admin.page-header :title="$guild->name" :crumbs="['Jogadores' => null, 'Guildas' => route('admin.guilds')]"
        :description="App\Support\DisplayNumber::format($guild->members).' membro(s) · líder '.($guild->leader_name ?? '—')" />
@endsection

@section('content')
    <x-alert error="guild" />

    @if ($guild->locked_at)
        <x-alert type="warning" icon="lock" title="Perfil travado pela equipe">
            Desde <x-date :value="$guild->locked_at" />. Líder e vice não mudam descrição, mensagem do dia nem logo.{{ $guild->locked_reason ? ' Motivo: '.$guild->locked_reason : '' }}
        </x-alert>
    @endif

    <div class="grid grid-cols-1 gap-3 lg:grid-cols-[3fr_2fr]">
        <x-admin.card title="Perfil" icon="file-text">
            <div class="space-y-4">
                <div class="flex items-start gap-3">
                    <x-guild.logo :name="$guild->name" :src="$guild->logo" size="gd-logo-lg" />
                    <div class="min-w-0 flex-1">
                        <p class="text-[11px] font-semibold uppercase text-muted">Logo</p>
                        <p class="text-xs">{{ $guild->logo ? 'Enviado pela guilda.' : 'Escudo padrão (sem logo).' }}</p>
                        @if ($canModerate && $guild->logo)
                            <x-disclosure title="Remover logo" class="mt-1">
                                <form method="POST" action="{{ route('admin.guilds.logo.remove', $guild->id) }}" class="space-y-2" data-confirm="Remover o logo desta guilda?">
                                    @csrf
                                    <x-field name="reason" id="reason-logo" label="Motivo" mark="required" minlength="5" maxlength="255" required placeholder="Ex.: Imagem ofensiva" />
                                    <x-button variant="danger" size="sm" icon="image-off">Remover logo</x-button>
                                </form>
                            </x-disclosure>
                        @endif
                    </div>
                </div>

                @foreach (['motd' => ['Mensagem do dia', trim((string) $guild->motd)], 'description' => ['Descrição', (string) $guild->description]] as $field => [$label, $text])
                    <div>
                        <p class="text-[11px] font-semibold uppercase text-muted">{{ $label }}</p>
                        @if ($text !== '')
                            <p class="whitespace-pre-line break-words text-xs">{{ $text }}</p>
                            @if ($canModerate)
                                <x-disclosure :title="'Apagar '.mb_strtolower($label)" class="mt-1">
                                    <form method="POST" action="{{ route('admin.guilds.clear', [$guild->id, $field]) }}" class="space-y-2" data-confirm="Apagar {{ mb_strtolower($label) }} desta guilda?">
                                        @csrf
                                        <x-field name="reason" :id="'reason-'.$field" label="Motivo" mark="required" minlength="5" maxlength="255" required placeholder="Ex.: Ofensa a outro jogador" />
                                        <x-button variant="danger" size="sm" icon="eraser">Apagar</x-button>
                                    </form>
                                </x-disclosure>
                            @endif
                        @else
                            <p class="text-xs text-muted">Vazia.</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </x-admin.card>

        <div class="space-y-3">
            <x-admin.card title="Guilda" icon="shield" flush>
                <x-table variant="info">
                    <tr><th>Líder</th><td>
                        @if ($guild->leader_name)
                            <a href="{{ route('admin.players.show', $guild->leader_account) }}" class="rt-link">{{ $guild->leader_name }}</a>
                        @else
                            —
                        @endif
                    </td></tr>
                    <tr><th>Membros</th><td><x-number :value="$guild->members" /></td></tr>
                    <tr><th>Fundada</th><td><x-date :value="(int) $guild->creationdata" format="date" empty="—" /></td></tr>
                    <tr><th>Guildhall</th><td>
                        @if ($hall)
                            <a href="{{ route('admin.houses.show', $hall->id) }}" class="rt-link">{{ $hall->name }}</a>
                        @else
                            —
                        @endif
                    </td></tr>
                    <tr><th>Página pública</th><td><a href="{{ route('guilds.show', $guild->name) }}" class="rt-link" target="_blank" rel="noopener">Abrir no site</a></td></tr>
                </x-table>
            </x-admin.card>

            @if ($canModerate)
                <x-admin.card title="Moderar" icon="shield-alert">
                    <div class="space-y-3">
                        @if ($guild->locked_at)
                            <form method="POST" action="{{ route('admin.guilds.lock', $guild->id) }}" data-confirm="Liberar o perfil? Líder e vice voltam a poder editar.">
                                @csrf
                                <x-button variant="secondary" size="sm" icon="lock-open" block>Liberar perfil</x-button>
                            </form>
                        @else
                            <x-disclosure title="Travar perfil" summary="Impede líder e vice de mudar descrição, mensagem e logo.">
                                <form method="POST" action="{{ route('admin.guilds.lock', $guild->id) }}" class="space-y-2">
                                    @csrf
                                    <x-field name="reason" id="reason-lock" label="Motivo" mark="required" minlength="5" maxlength="255" required placeholder="Aparece para o líder" />
                                    <x-button variant="secondary" size="sm" icon="lock">Travar</x-button>
                                </form>
                            </x-disclosure>
                        @endif

                        @if ($canBan)
                            <x-disclosure title="Renomear guilda" summary="Segue as regras de nome e a lista de nomes proibidos." :open="$errors->has('name')">
                                <form method="POST" action="{{ route('admin.guilds.rename', $guild->id) }}" class="space-y-2" data-confirm="Trocar o nome desta guilda?">
                                    @csrf
                                    <x-field name="name" label="Nome novo" mark="required" maxlength="29" required :value="old('name')" />
                                    <x-field name="reason" id="reason-rename" label="Motivo" mark="required" minlength="5" maxlength="255" required />
                                    <x-button size="sm" icon="pencil">Renomear</x-button>
                                </form>
                            </x-disclosure>
                            <x-disclosure title="Dissolver guilda" summary="Apaga membros, ranks, convites, perfil e logo. Não tem volta.">
                                <form method="POST" action="{{ route('admin.guilds.dissolve', $guild->id) }}" class="space-y-2"
                                    data-confirm="Dissolver {{ $guild->name }}? Todos os {{ $guild->members }} membros saem e o perfil é apagado." data-confirm-type="{{ $guild->name }}" data-confirm-variant="danger">
                                    @csrf
                                    <x-field name="reason" id="reason-dissolve" label="Motivo" mark="required" minlength="5" maxlength="255" required />
                                    <x-button variant="danger" size="sm" icon="trash-2">Dissolver</x-button>
                                </form>
                            </x-disclosure>
                        @endif
                    </div>
                </x-admin.card>
            @endif
        </div>
    </div>

    <x-admin.card :title="'Membros ('.$members->count().')'" icon="users" flush>
        @if ($members->isEmpty())
            <x-admin.empty icon="users">Nenhum membro.</x-admin.empty>
        @else
            <x-table scroll>
                <thead><tr><th>Personagem</th><th>Rank</th><th>Level</th><th>Online</th></tr></thead>
                <tbody>
                    @foreach ($members as $member)
                        <tr>
                            <td><a href="{{ route('admin.players.show', $member->account_id) }}" class="rt-link">{{ $member->name }}</a>@if ($member->nick)<span class="text-[11px] text-muted"> ({{ $member->nick }})</span>@endif</td>
                            <td>{{ $member->rank }}</td>
                            <td><x-number :value="$member->level" /></td>
                            <td><x-online-dot :online="$member->online" show-offline /></td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
    </x-admin.card>

    <div class="grid grid-cols-1 gap-3 lg:grid-cols-2">
        <x-admin.card title="Registro da guilda" icon="scroll-text" flush>
            @if ($events->isEmpty())
                <x-admin.empty icon="scroll-text">Nada registrado pelo site.</x-admin.empty>
            @else
                <x-timeline>
                    @foreach ($events as $event)
                        <x-timeline.item :title="$event->text()" :icon="$event->icon()" :variant="$event->type === 'moderated' ? 'warning' : 'neutral'" :date="$event->created_at" />
                    @endforeach
                </x-timeline>
            @endif
        </x-admin.card>

        <x-admin.card title="Ações da equipe" icon="history" flush>
            @if ($staffLog->isEmpty())
                <x-admin.empty icon="history">Nenhuma ação da equipe nesta guilda.</x-admin.empty>
            @else
                <x-timeline>
                    @foreach ($staffLog as $log)
                        <x-timeline.item :title="$log->actionLabel()" icon="shield-alert" :variant="$log->isSensitive() ? 'warning' : 'neutral'" :date="$log->created_at" :by="$log->actor?->name">
                            @if ($log->reason)<p>{{ $log->reason }}</p>@endif
                            @foreach ($log->details() as $label => $value)
                                <p class="text-[11px] text-muted">{{ $label }}: {{ $value }}</p>
                            @endforeach
                        </x-timeline.item>
                    @endforeach
                </x-timeline>
            @endif
        </x-admin.card>
    </div>
@endsection
