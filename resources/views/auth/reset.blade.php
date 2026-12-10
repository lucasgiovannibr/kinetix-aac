@extends('layouts.app')

@section('title', 'Nova senha')

@section('content')
    <x-panel title="Definir nova senha" icon="lock">
        <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <x-field name="email" label="E-mail" type="email" icon="mail" :value="$email" autocomplete="email" required />
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-field name="password" label="Nova senha" type="password" icon="lock" placeholder="Mínimo de 8 caracteres" autocomplete="new-password" strength required />
                <x-field name="password_confirmation" label="Confirmar nova senha" type="password" icon="lock" placeholder="Repita a nova senha" autocomplete="new-password" required />
            </div>
            <div class="flex justify-center">
                <x-button size="lg" icon="key-round">Redefinir senha</x-button>
            </div>
        </form>
    </x-panel>
@endsection
