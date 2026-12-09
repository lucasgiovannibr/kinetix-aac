@extends('layouts.app')

@section('title', 'Guia para iniciantes')

@php
    $name = config('ot.name');
    $vocations = [
        ['Knight', 'swords', 'Combate corpo a corpo, muita vida e defesa.', ['Treine skills de arma e shielding desde cedo.', 'Use magias de área como exori em grupos de criaturas.', 'Mantenha o equipamento de defesa sempre atualizado.']],
        ['Paladin', 'zap', 'Ataque à distância com bom equilíbrio entre vida e mana.', ['Divida o treino entre distance e shielding.', 'Leve munição de sobra para cada hunt.', 'Aprenda a manter distância das criaturas enquanto ataca.']],
        ['Sorcerer', 'sparkles', 'Magia de ataque com dano alto e pouca defesa.', ['Suba o magic level para aumentar o dano.', 'Escolha o elemento conforme a fraqueza da criatura.', 'Nunca saia de casa sem mana potions.']],
        ['Druid', 'book-open', 'Magia da natureza e cura, essencial em grupos.', ['Domine as magias de cura, inclusive a de curar outros jogadores.', 'Gelo e terra são o seu dano principal.', 'Em times, a sua prioridade é manter o grupo vivo.']],
        ['Monk', 'award', 'Artes marciais com ataques desarmados e cura própria.', ['Treine fist fighting e magic level juntos.', 'Alterne ataques e magias de cura conforme a hunt.', 'Aproveite a mobilidade para controlar as criaturas.']],
    ];
@endphp

@section('content')
    <x-panel title="Guia para Iniciantes" icon="book-open">
        <p class="text-xs">Bem-vindo ao {{ $name }}! Este guia mostra o caminho para começar a sua aventura.</p>
        <p class="mt-2 text-xs">Antes de começar, confira as rates do servidor, o mundo e as regras do jogo.</p>
        <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs">
            <a href="{{ route('serverinfo') }}" class="rt-link underline">Rates e informações do servidor</a>
            <a href="{{ route('worlds') }}" class="rt-link underline">Mundos do jogo</a>
            <a href="{{ route('legal.show', 'rules') }}" class="rt-link underline">Regras do jogo</a>
        </div>
    </x-panel>

    <x-panel title="Passo 1: Baixar o Client" icon="download">
        <p class="mb-3 text-xs">Baixe o client do {{ $name }} para Windows e extraia em uma pasta do seu computador.</p>
        <x-button variant="success" icon="download" :href="route('download')">Baixar Client</x-button>
    </x-panel>

    <x-panel title="Passo 2: Criar uma Conta" icon="user-plus">
        <p class="mb-2 text-xs">Crie a sua conta no site. Você vai precisar de:</p>
        <ul class="mb-3 list-disc space-y-1 pl-5 text-xs">
            <li>Um endereço de e-mail válido</li>
            <li>Um nome de conta único</li>
            <li>Uma senha forte</li>
        </ul>
        @guest
            <x-button icon="user-plus" :href="route('register')">Criar Conta</x-button>
        @else
            <x-button icon="user-plus" :href="route('account.characters.create')">Criar Personagem</x-button>
        @endguest
    </x-panel>

    <x-panel title="Passo 3: Escolher sua Vocação" icon="users">
        <p class="mb-3 text-xs">Ao chegar ao level 8, você escolhe uma das vocações:</p>
        <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($vocations as [$voc, $ico, $desc])
                <x-card compact>
                    <p class="flex items-center gap-1.5 text-xs font-semibold"><x-icon :name="$ico" class="w-3.5 h-3.5" />{{ $voc }}</p>
                    <p class="mt-0.5 text-[11px] text-[var(--text-muted)]">{{ $desc }}</p>
                </x-card>
            @endforeach
        </div>
    </x-panel>

    @if (config('ot.guide.cities'))
        <x-panel title="Passo 4: Explorar o Mundo" icon="map">
            <p class="mb-2 text-xs">Depois de escolher a vocação, conheça as principais cidades:</p>
            <ul class="space-y-1 text-xs">
                @foreach (config('ot.guide.cities') as [$city, $about])
                    <li class="flex gap-2"><span class="text-[var(--text-muted)]">•</span><span><strong>{{ $city }}</strong> - {{ $about }}</span></li>
                @endforeach
            </ul>
        </x-panel>
    @endif

    <x-panel title="Dicas Úteis" icon="sparkles">
        <ul class="space-y-1.5 text-xs">
            @foreach (['Leve sempre supplies (potions e runas) quando for caçar.', 'Entre em uma guilda para fazer amigos e conseguir ajuda.', 'Pegue a recompensa diária todos os dias.'] as $tip)
                <li class="flex gap-2"><span class="font-bold text-[var(--color-success)]">✓</span>{{ $tip }}</li>
            @endforeach
            @php $discord = config('ot.links.discord'); @endphp
            <li class="flex gap-2"><span class="font-bold text-[var(--color-success)]">✓</span><span>Entre no nosso @if ($discord && $discord !== '#')<a href="{{ $discord }}" target="_blank" rel="noopener noreferrer" class="rt-link underline">Discord</a>@else Discord @endif para tirar dúvidas com a comunidade.</span></li>
        </ul>
    </x-panel>

    <x-panel title="Dicas por Vocação" icon="award">
        <div class="grid gap-3 sm:grid-cols-2">
            @foreach ($vocations as [$voc, $ico, , $tips])
                <div>
                    <p class="mb-1 text-xs font-semibold">{{ $voc }}</p>
                    <ul class="list-disc space-y-0.5 pl-5 text-[11px]">@foreach ($tips as $tip)<li>{{ $tip }}</li>@endforeach</ul>
                </div>
            @endforeach
        </div>
    </x-panel>
@endsection
