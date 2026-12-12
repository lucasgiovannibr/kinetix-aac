@extends('layouts.admin')

@section('title', 'Editar cargo')

@section('header')
    <x-admin.page-header :title="$accountName" :crumbs="['Sistema' => null, 'Equipe' => route('admin.staff')]">
        <x-slot:badges><x-badge variant="gold" soft>{{ $member->role->label() }}</x-badge></x-slot:badges>
        <x-slot:meta>
            <x-admin.meta icon="globe">Mundos: {{ $member->worldsLabel() }}</x-admin.meta>
            <x-admin.meta icon="calendar">Na equipe desde <x-date :value="$member->created_at" format="date" />@if ($addedBy), por {{ $addedBy }}@endif</x-admin.meta>
            <x-admin.meta :icon="$twoFactor ? 'shield-check' : 'shield-off'">Verificação em 2 etapas: <strong>{{ $twoFactor ? ($twoFactor === 'app' ? 'app' : 'e-mail') : 'desligada' }}</strong></x-admin.meta>
            <x-admin.meta icon="activity"><strong>{{ $actions30 }}</strong> {{ $actions30 === 1 ? 'ação' : 'ações' }} em 30 dias</x-admin.meta>
        </x-slot:meta>
        <x-slot:actions>
            @can('players.view')
                <x-button variant="secondary" size="sm" icon="user" :href="route('admin.players.show', $member->account_id)">Ficha da conta</x-button>
            @endcan
            @can('audit.view')
                <x-button variant="secondary" size="sm" icon="scroll-text" :href="route('admin.audit', ['actor' => $member->account_id])">Todas as ações</x-button>
            @endcan
        </x-slot:actions>
    </x-admin.page-header>
@endsection

@section('content')
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <x-admin.card title="Cargo" icon="shield-user">
            <form method="POST" action="{{ route('admin.staff.update', $member) }}" class="space-y-3">
                @csrf
                @method('PUT')
                <x-admin.staff-role-fields :roles="$roles" :worlds="$worlds" :multi-world="$multiWorld" :role="$member->role->value" :member-worlds="$member->worlds" />
                <x-button variant="success" icon="save">Salvar cargo</x-button>
            </form>
            @if ($member->permissions)
                <x-slot:footer><p class="text-[11px] text-muted">Trocar o cargo apaga as permissões ajustadas desta pessoa.</p></x-slot:footer>
            @endif
        </x-admin.card>

        <x-admin.card title="Retirar da equipe" icon="user-minus">
            <form method="POST" action="{{ route('admin.staff.destroy', $member) }}" class="space-y-3"
                data-confirm="Retirar {{ $accountName }} da equipe? A conta perde o acesso ao painel na hora.">
                @csrf
                @method('DELETE')
                <p class="text-xs">A conta continua existindo e jogando normalmente; ela só perde o acesso ao painel.</p>
                <x-field name="reason" id="revoke-reason" label="Motivo" maxlength="255" mark="optional" hint="Fica no log de auditoria." />
                <x-button variant="danger" icon="user-minus">Retirar da equipe</x-button>
            </form>
        </x-admin.card>
    </div>

    <x-admin.card title="Permissões desta pessoa" icon="key-round">
        @if ($isAdmin)
            <p class="text-xs">Administradores podem fazer tudo no painel. Para limitar esta pessoa, troque o cargo dela.</p>
        @else
            <form method="POST" action="{{ route('admin.staff.permissions', $member) }}" class="space-y-3">
                @csrf
                @method('PUT')
                <input type="hidden" name="current_role" value="{{ $member->role->value }}">
                <p class="text-xs text-muted">Marque o que {{ $accountName }} pode fazer. O cargo {{ $member->role->label() }} define o ponto de partida, e o que você mudar vale só para esta pessoa.</p>
                <x-alert error="permissions" />
                <x-form.error name="current_role" />
                <div class="grid grid-cols-1 gap-2 md:grid-cols-2">
                    @foreach ($permissions as $permission)
                        <x-checkbox name="permissions[]" :value="$permission['value']" :hint="$permission['requires'] ? 'Precisa de: '.$permission['requires'] : null"
                            :checked="old('current_role') !== null ? in_array($permission['value'], (array) old('permissions'), true) : $permission['granted']">
                            {{ $permission['label'] }}
                            @if ($permission['granted'] && ! $permission['byRole'])<x-badge variant="success" soft>Além do cargo</x-badge>
                            @elseif (! $permission['granted'] && $permission['byRole'])<x-badge variant="danger" soft>Tirada</x-badge>@endif
                        </x-checkbox>
                    @endforeach
                </div>
                <x-field name="reason" id="permissions-reason" label="Motivo" maxlength="255" mark="optional" hint="Fica no log de auditoria." />
                <x-button variant="success" icon="save">Salvar permissões</x-button>
            </form>
        @endif
    </x-admin.card>

    <x-admin.card title="Últimas ações no painel" icon="activity" flush>
        <x-admin.audit-table :logs="$recent" />
    </x-admin.card>

    @if ($history->isNotEmpty())
        <x-admin.card title="Histórico do cargo" icon="history" flush>
            <x-admin.audit-table :logs="$history" />
        </x-admin.card>
    @endif
@endsection
