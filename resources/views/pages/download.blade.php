@extends('layouts.app')

@section('title', 'Download do cliente para Windows')

@php
    $url = config('ot.download.client_url');
    $size = config('ot.download.client_size');
@endphp

@section('content')
    <x-panel title="Download" icon="download">
        <p class="mb-3 text-xs">O cliente do {{ config('ot.name') }} está disponível para Windows. Baixe, extraia e entre com a sua conta.</p>

        <div class="dl-card">
            <span class="dl-icon"><img src="/images/brand/icon.png" alt="" class="w-9 h-9"></span>
            <div class="flex-1 min-w-0">
                <p class="text-sm font-semibold">Cliente {{ config('ot.name') }}</p>
                <p class="text-[10px] text-[var(--text-muted)]">Windows 10/11 · 64 bits · Versão {{ config('ot.client_version') }}@if ($size) · {{ $size }}@endif</p>
                <p class="mt-1 text-[11px]">O cliente do jogo para o mundo {{ config('ot.client.world_name') }}.</p>
            </div>
            @if ($url)
                <x-button variant="success" size="lg" icon="download" :href="$url" rel="nofollow">Baixar para Windows</x-button>
            @else
                <x-button size="lg" disabled href="#">Indisponível</x-button>
            @endif
        </div>
        @unless ($url)
            <p class="mt-2 text-center text-[10px] text-[var(--text-muted)]">O link do cliente ainda não foi publicado.</p>
        @endunless

        <ol class="mt-4 list-decimal space-y-1 pl-5 text-xs">
            <li>Baixe o arquivo e extraia em uma pasta (ex.: <span class="font-mono">C:\Games\{{ config('ot.name') }}</span>).</li>
            <li>Abra o executável do cliente.</li>
            <li>Entre com o e-mail ou nome da conta e a senha. Ainda não tem conta? <a href="{{ route('register') }}" class="rt-link">Crie uma aqui</a>.</li>
        </ol>
    </x-panel>

    <x-panel title="Requisitos do Sistema" icon="settings">
        <div class="overflow-x-auto">
            <table class="si-table">
                <thead><tr><th>Item</th><th>Mínimo</th><th>Recomendado</th></tr></thead>
                <tbody>
                    @foreach (config('ot.download.requirements') as [$item, $min, $rec])
                        <tr><td class="font-semibold">{{ $item }}</td><td>{{ $min }}</td><td>{{ $rec }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-panel>
@endsection
