@extends('layouts.app')

@section('title', 'Criar Conta')

@section('content')
    <section class="frame mb-4"><div class="frame-head">Criar Conta</div></section>

    <div class="parchment mx-auto max-w-md p-6">
        <form method="POST" action="/register" class="space-y-4">
            @csrf
            <x-field name="name" label="Nome da conta (letras e números)" autocomplete="username" minlength="3" maxlength="32" required autofocus />
            <x-field name="email" label="E-mail" type="email" autocomplete="email" required />
            <x-field name="password" label="Senha (mínimo 8 caracteres)" type="password" autocomplete="new-password" required />
            <x-field name="password_confirmation" label="Confirmar senha" type="password" autocomplete="new-password" required />

            <label class="flex items-start gap-2 text-xs">
                <input type="checkbox" name="terms" value="1" class="mt-0.5" @checked(old('terms')) required>
                <span>Li e aceito os <a href="/legal" class="font-semibold underline">termos de uso</a>.</span>
            </label>
            @error('terms')
                <p class="text-xs font-medium text-red-700">{{ $message }}</p>
            @enderror

            <button class="btn btn-gold w-full py-2.5">Criar conta</button>
        </form>

        <p class="mt-4 text-center text-xs">Já tem conta? <a href="/login" class="font-semibold underline">Entrar</a></p>
    </div>
@endsection
