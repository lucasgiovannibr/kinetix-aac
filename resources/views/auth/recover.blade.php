@extends('layouts.app')

@section('title', 'Perdeu a Conta?')

@section('content')
    <section class="frame mb-4"><div class="frame-head">Perdeu a Conta?</div></section>

    <div class="parchment mx-auto max-w-md p-6">
        <p class="mb-4 text-sm">Informe o e-mail da conta. Enviaremos um link para você definir uma nova senha.</p>

        @if (session('status'))
            <p class="mb-4 rounded border border-moss-600/40 bg-moss-500/15 px-3 py-2 text-xs font-medium text-moss-600">{{ session('status') }}</p>
        @endif

        <form method="POST" action="/recover" class="space-y-4">
            @csrf
            <x-field name="email" label="E-mail" type="email" autocomplete="email" required autofocus />
            <button class="btn btn-gold w-full py-2.5">Enviar link</button>
        </form>
    </div>
@endsection
