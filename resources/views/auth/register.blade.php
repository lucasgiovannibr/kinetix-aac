@extends('layouts.app')

@section('title', 'Criar Conta')

@section('content')
    <x-panel title="Criar Conta" icon="user-plus">
        <form method="POST" action="/register" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-field name="name" label="Nome da Conta" icon="user" placeholder="Letras e números" hint="De 3 a 32 caracteres, só letras e números." autocomplete="username" minlength="3" maxlength="32" required autofocus />
                <x-field name="email" label="E-mail" type="email" icon="mail" placeholder="seu@email.com" autocomplete="email" required />
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-field name="password" label="Senha" type="password" icon="lock" placeholder="Mínimo de 8 caracteres" autocomplete="new-password" required />
                <x-field name="password_confirmation" label="Confirmar Senha" type="password" icon="lock" placeholder="Repita sua senha" autocomplete="new-password" required />
            </div>

            <div class="pt-2 border-t border-[var(--box-inner-border)] space-y-3">
                <label class="flex items-start gap-3 text-xs cursor-pointer">
                    <input type="checkbox" name="terms" value="1" class="rt-check" @checked(old('terms')) required>
                    <span>Li e aceito as <a href="/legal/rules" target="_blank" class="rt-link">Regras do Jogo</a>, <a href="/legal/agreement" target="_blank" class="rt-link">Contrato de Serviço</a> e <a href="/legal/privacy" target="_blank" class="rt-link">Política de Privacidade</a></span>
                </label>
                @error('terms')
                    <p class="text-[11px] font-medium text-[var(--color-danger)]">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex justify-center">
                <x-button size="lg" icon="user-plus">Criar conta</x-button>
            </div>
        </form>

        <div class="rt-divider"><span>OU</span></div>
        <p class="text-center text-xs">Já tem conta? <a href="/login" class="rt-link font-semibold">Entrar</a></p>
    </x-panel>
@endsection
