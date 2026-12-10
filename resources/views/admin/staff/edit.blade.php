@extends('layouts.admin')

@section('title', 'Editar cargo')

@section('header')
    <x-admin.page-header :title="$accountName" :crumbs="['Sistema' => null, 'Equipe' => route('admin.staff')]">
        <x-slot:badges><x-badge variant="gold" soft>{{ $member->role->label() }}</x-badge></x-slot:badges>
        <x-slot:meta>
            <x-admin.meta icon="globe">Mundos: {{ $member->worldsLabel() }}</x-admin.meta>
            <x-admin.meta icon="calendar">Na equipe desde {{ $member->created_at?->setTimezone(config('app.timezone'))->format('d/m/Y') }}</x-admin.meta>
        </x-slot:meta>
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
@endsection
