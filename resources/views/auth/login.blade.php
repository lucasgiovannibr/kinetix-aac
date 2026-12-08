@extends('layouts.app')

@section('title', 'Entrar')

@section('content')
    <section class="frame mb-4"><div class="frame-head">Entrar</div></section>

    <div class="parchment mx-auto max-w-md p-6">
        @if (session('status'))
            <p class="mb-4 rounded border border-moss-600/40 bg-moss-500/15 px-3 py-2 text-xs font-medium text-moss-600">{{ session('status') }}</p>
        @endif

        <form method="POST" action="/login" class="space-y-4">
            @csrf
            <x-field name="login" label="Conta ou e-mail" autocomplete="username" required autofocus />
            <x-field name="password" label="Senha" type="password" autocomplete="current-password" required />

            <button class="btn btn-gold w-full py-2.5">Entrar</button>
        </form>

        <div class="mt-4 flex justify-between text-xs">
            <a href="/recover" class="font-semibold text-parch-700 underline">Perdeu a conta?</a>
            <a href="/register" class="font-semibold text-parch-700 underline">Criar conta</a>
        </div>
    </div>
@endsection
