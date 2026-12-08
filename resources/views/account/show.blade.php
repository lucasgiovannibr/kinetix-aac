@extends('layouts.app')

@section('title', 'Minha Conta')

@section('content')
    <section class="frame mb-4"><div class="frame-head">Minha Conta</div></section>

    @if (session('status'))
        <p class="parchment mb-4 px-4 py-2 text-xs font-semibold text-moss-600">{{ session('status') }}</p>
    @endif

    <div class="parchment mb-4 p-5">
        <h2 class="mb-3 font-display text-lg font-bold text-parch-700">Dados da conta</h2>
        <dl class="grid grid-cols-[auto_1fr] gap-x-6 gap-y-1.5 text-sm">
            <dt class="font-semibold">Conta</dt><dd>{{ $account->name }}</dd>
            <dt class="font-semibold">E-mail</dt><dd>{{ $account->email }}</dd>
            <dt class="font-semibold">VIP</dt><dd>{{ $account->vip_days }} {{ $account->vip_days === 1 ? 'dia' : 'dias' }}</dd>
            <dt class="font-semibold">Coins</dt><dd>{{ number_format($account->coins, 0, ',', '.') }}</dd>
            <dt class="font-semibold">Criada em</dt>
            <dd>{{ $account->creation ? \Illuminate\Support\Carbon::createFromTimestamp($account->creation)->translatedFormat('d \d\e F \d\e Y') : '—' }}</dd>
        </dl>
    </div>

    <div class="parchment mb-4 p-5">
        <h2 class="mb-3 font-display text-lg font-bold text-parch-700">Personagens</h2>
        @if ($players->isEmpty())
            <p class="text-sm">Você ainda não tem personagens. A criação de personagens chega em breve.</p>
        @else
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-parch-700/40 text-left text-xs uppercase tracking-wide text-parch-700">
                        <th class="py-1.5">Nome</th><th>Level</th><th>Vocação</th><th class="text-right">Status</th><th class="text-right">No client</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($players as $player)
                        <tr class="border-b border-parch-700/15">
                            @php($option = $options[$player->id] ?? null)
                            <td class="py-1.5 font-semibold">
                                {{ $player->name }}
                                @if ($option?->main)<span class="ml-1 text-xs text-moss-600">(principal)</span>@endif
                                @if ($option?->hidden)<span class="ml-1 text-xs text-parch-700/70">(oculto)</span>@endif
                            </td>
                            <td>{{ $player->level }}</td>
                            <td>{{ $player->vocation_name }}</td>
                            <td class="text-right">
                                @if (in_array($player->id, $online))
                                    <span class="font-semibold text-moss-600">Online</span>
                                @else
                                    <span class="text-parch-700/70">Offline</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-right">
                                <form method="POST" action="/account/characters/{{ $player->id }}/main" class="inline">
                                    @csrf
                                    <button class="text-xs underline">{{ $option?->main ? 'Desmarcar principal' : 'Tornar principal' }}</button>
                                </form>
                                <form method="POST" action="/account/characters/{{ $player->id }}/hidden" class="ml-2 inline">
                                    @csrf
                                    <button class="text-xs underline">{{ $option?->hidden ? 'Mostrar' : 'Ocultar' }}</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="parchment p-5">
        <h2 class="mb-3 font-display text-lg font-bold text-parch-700">Alterar senha</h2>
        <form method="POST" action="/account/password" class="max-w-sm space-y-3">
            @csrf
            <x-field name="current_password" label="Senha atual" type="password" autocomplete="current-password" required />
            <x-field name="password" label="Nova senha" type="password" autocomplete="new-password" required />
            <x-field name="password_confirmation" label="Confirmar nova senha" type="password" autocomplete="new-password" required />
            <button class="btn btn-gold">Salvar</button>
        </form>
    </div>
@endsection
