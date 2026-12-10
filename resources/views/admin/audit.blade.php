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
                <x-select name="actor" :options="$actors" :selected="$actor" placeholder="Toda a equipe" aria-label="Quem" class="w-40" />
                <x-select name="action" :options="$actions" :selected="$action" placeholder="Todas as ações" aria-label="Ação" class="w-44" />
                <x-input type="date" name="from" :value="$from" aria-label="De" title="De" class="w-36" />
                <x-input type="date" name="to" :value="$to" aria-label="Até" title="Até" class="w-36" />
                <x-input type="search" name="search" :value="$search" maxlength="60" placeholder="Alvo (conta, ticket...)" aria-label="Alvo" class="w-44" />
                <x-button size="sm" icon="search" class="h-[30px]">Filtrar</x-button>
                @if ($actor !== '' || $action !== '' || $from || $to || $search !== '')
                    <x-button variant="secondary" size="sm" :href="route('admin.audit')" icon="x" class="h-[30px]">Limpar</x-button>
                @endif
            </form>
        </x-slot:actions>
        <x-admin.audit-table :logs="$logs" />
        @if ($logs->hasPages())
            <x-slot:footer><x-pagination :paginator="$logs" label="registros" /></x-slot:footer>
        @endif
    </x-admin.card>
@endsection
