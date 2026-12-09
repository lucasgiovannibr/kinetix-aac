@extends('layouts.app')

@section('title', $doc['title'])

@php
    $badges = ['required' => ['Obrigatório', 'lg-badge-required'], 'forbidden' => ['Não permitido', 'lg-badge-forbidden']];
    $number = 0;
@endphp

@section('content')
    {{-- Cabeçalho: título, Voltar, introdução e (no Live Partners) os cartões de regras --}}
    <x-panel :title="$doc['title']" :icon="$doc['icon'] ?? 'file-text'">
        <x-slot:actions>
            <a href="{{ route('legal') }}" class="lg-back"><x-icon name="arrow-right" class="w-3 h-3 rotate-180" />Voltar</a>
        </x-slot:actions>
        <div class="lg-text">
            @if ($updated)<p class="text-[11px] text-[var(--text-muted)]">Última atualização: {{ \Illuminate\Support\Carbon::parse($updated)->locale('pt_BR')->translatedFormat('F \d\e Y') }}</p>@endif
            <p>{!! $doc['intro'] ?? e($doc['description']).'.' !!}</p>
        </div>
        @if (! empty($doc['cards']))
            <ol class="mt-3 space-y-2">
                @foreach ($doc['cards'] as $i => [$title, $text, $badge, $icon])
                    <li class="lg-card {{ $badge ? 'lg-card-'.$badge : '' }}">
                        <span class="lg-cardIcon"><x-icon :name="$icon" class="w-4 h-4" /></span>
                        <div class="min-w-0 space-y-1">
                            <p class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm font-bold">
                                <span class="text-[var(--text-muted)]">{{ $i + 1 }}.</span>{{ $title }}
                                @if ($badge)<span class="lg-badge {{ $badges[$badge][1] }}">{{ $badges[$badge][0] }}</span>@endif
                            </p>
                            <p class="text-xs leading-relaxed text-[var(--text-muted)]">{{ $text }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        @endif
    </x-panel>

    @foreach ($doc['sections'] as $section)
        @if (isset($section['items']))
            {{-- Regras: cada item abre ao clicar --}}
            <x-panel :title="$section['title']" body-class="!p-0">
                @foreach ($section['items'] as [$title, $summary, $details])
                    <details class="lg-item">
                        <summary>
                            <x-icon name="chevron-right" class="lg-itemChevron w-3.5 h-3.5" />
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium">{{ $title }}</span>
                                <span class="mt-0.5 block text-xs text-[var(--text-muted)]">{{ $summary }}</span>
                            </span>
                        </summary>
                        <div class="lg-itemBody">{!! $details !!}</div>
                    </details>
                @endforeach
            </x-panel>
        @elseif (isset($section['clauses']))
            {{-- Contratos: seção numerada com cláusulas 1.1., 1.2., ... --}}
            @php $number++; @endphp
            <x-panel :title="$number.' - '.$section['title']">
                <div class="lg-text">
                    @foreach ($section['clauses'] as $c => $clause)
                        <p><strong>{{ $number }}.{{ $c + 1 }}.</strong> {!! $clause !!}</p>
                    @endforeach
                </div>
            </x-panel>
        @else
            <x-panel :title="$section['title']">
                <div class="lg-text">{!! $section['body'] !!}</div>
            </x-panel>
        @endif
    @endforeach

    @if (! empty($doc['outro']))
        <div class="pb-body lg-box"><div class="pb-content lg-text">{!! $doc['outro'] !!}</div></div>
    @endif
@endsection
