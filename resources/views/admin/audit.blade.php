@extends('layouts.admin')

@section('title', 'Log de auditoria')

@section('header')
    <x-admin.page-header title="Log de auditoria" :crumbs="['Sistema' => null]"
        description="Tudo o que a equipe faz pelo site ou pelo terminal. Os registros não podem ser alterados nem apagados." />
@endsection

@section('content')
    <x-admin.card flush>
        <x-slot:actions>
            <form method="GET" action="{{ route('admin.audit') }}" class="flex flex-wrap items-center gap-1.5">
                <x-select name="action" :options="$actions" :selected="$action" placeholder="Todas as ações" aria-label="Ação" class="w-44" />
                <x-input type="search" name="search" :value="$search" maxlength="60" placeholder="Conta ou personagem" aria-label="Alvo" class="w-48" />
                <x-button size="sm" icon="search" class="h-[30px]">Filtrar</x-button>
            </form>
        </x-slot:actions>
        <x-admin.audit-table :logs="$logs" />
        @if ($logs->hasPages())<x-slot:footer><x-pagination :paginator="$logs" label="registros" /></x-slot:footer>
        @endif
    </x-admin.card>
@endsection
