@extends('layouts.app')

@section('title', 'Nova senha')

@section('content')
    <section class="frame mb-4"><div class="frame-head">Definir nova senha</div></section>

    <div class="parchment mx-auto max-w-md p-6">
        <form method="POST" action="/reset-password" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <x-field name="email" label="E-mail" type="email" :value="$email" autocomplete="email" required />
            <x-field name="password" label="Nova senha (mínimo 8 caracteres)" type="password" autocomplete="new-password" required />
            <x-field name="password_confirmation" label="Confirmar nova senha" type="password" autocomplete="new-password" required />
            <button class="btn btn-gold w-full py-2.5">Redefinir senha</button>
        </form>
    </div>
@endsection
