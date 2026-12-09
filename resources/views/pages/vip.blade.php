@extends('layouts.app')

@section('title', 'VIP & Loyalty')

@php
    $cell = fn ($v) => $v === true ? '<span class="vp-yes">✓</span>' : ($v === false ? '<span class="vp-no">✗</span>' : e($v));
    $n = fn ($v) => number_format((int) $v, 0, ',', '.');
    $titles = config('ot.loyalty.titles');
    $bonusFor = function (int $points) use ($rules) {
        $pct = 0;
        foreach (config('ot.loyalty.bonus') as [$min, $p]) { if ($points >= $min) { $pct = $p; } }
        return $pct * $rules['multiplier'];
    };
    $fmtPct = fn ($v) => $v > 0 ? '+'.rtrim(rtrim(number_format($v, 1, ',', ''), '0'), ',').'%' : '0';
@endphp

@section('content')
    <x-panel title="Benefícios VIP" icon="crown">
        <div class="overflow-x-auto">
            <table class="vp-table">
                <thead>
                    <tr>
                        <th>Benefício</th>
                        <th class="w-32 text-center"><span class="inline-flex items-center gap-1"><x-icon name="user" class="w-3 h-3" />Gratuita</span></th>
                        <th class="vp-col-vip w-32 text-center"><span class="inline-flex items-center gap-1"><x-icon name="crown" class="w-3 h-3" />VIP</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach (config('ot.vip.benefits') as $row)
                        <tr>
                            <td>
                                {{ $row[0] }}
                                @isset($row[3])<span class="vp-tip" title="{{ $row[3] }}" tabindex="0" aria-label="{{ $row[3] }}">i</span>@endisset
                            </td>
                            <td class="text-center">{!! $cell($row[1]) !!}</td>
                            <td class="vp-col-vip text-center">{!! $cell($row[2]) !!}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-3 flex flex-wrap justify-center gap-2">
            @auth
                <x-button icon="crown" :href="route('shop')">Comprar Tempo VIP</x-button>
            @else
                <x-button icon="log-in" :href="route('login')">Entre para comprar VIP</x-button>
            @endauth
        </div>
    </x-panel>

    @if ($rules['enabled'])
        <x-panel title="Informações de Loyalty" icon="award">
            <ul class="mb-3 list-disc space-y-1 pl-5 text-xs">
                @if ($rules['per_creation_day'] > 0)
                    <li>Cada dia de existência da conta concede {{ $rules['per_creation_day'] }} {{ $rules['per_creation_day'] === 1 ? 'ponto' : 'pontos' }} de loyalty.</li>
                @endif
                @if ($rules['per_premium_purchased'] > 0)
                    <li>Cada dia de VIP comprado concede {{ $rules['per_premium_purchased'] }} {{ $rules['per_premium_purchased'] === 1 ? 'ponto' : 'pontos' }} de loyalty, assim que a compra é creditada.</li>
                @endif
                @if ($rules['per_premium_spent'] > 0)
                    <li>Cada dia de VIP usado concede {{ $rules['per_premium_spent'] }} {{ $rules['per_premium_spent'] === 1 ? 'ponto' : 'pontos' }} de loyalty.</li>
                @endif
                <li>Os pontos definem o título e o bônus nas skills, conforme a tabela abaixo.</li>
                <li>O bônus vale para todos os personagens da conta e não pode ser transferido.</li>
                <li>O título aparece quando alguém dá look no personagem.</li>
                <li>Ao entrar no jogo, o server log mostra o bônus atual e quantos pontos você tem.</li>
            </ul>

            @if ($mine)
                <x-card class="mb-3 grid grid-cols-2 sm:grid-cols-4 gap-2 text-center text-[11px]">
                    <div><p class="text-[var(--text-muted)]">Seus pontos</p><p class="text-sm font-bold">{{ $n($mine['points']) }}</p></div>
                    <div><p class="text-[var(--text-muted)]">Título</p><p class="font-semibold">{{ $mine['title'] ?? 'Nenhum' }}</p></div>
                    <div><p class="text-[var(--text-muted)]">Bônus nas skills</p><p class="font-semibold">{{ $fmtPct($mine['bonus']) }}</p></div>
                    <div><p class="text-[var(--text-muted)]">Próximo título</p><p class="font-semibold">{!! $mine['next'] ? e($mine['next']['name']).'<br><span class="font-normal text-[var(--text-muted)]">faltam '.e($n($mine['next']['points'] - $mine['points'])).' pontos</span>' : '—' !!}</p></div>
                </x-card>
            @endif

            <div class="overflow-x-auto">
                <table class="vp-table">
                    <thead><tr><th>Título</th><th class="text-center">Pontos Necessários</th><th class="text-center">Bônus nas Skills</th></tr></thead>
                    <tbody>
                        @foreach ($titles as [$title, $points])
                            <tr @class(['vp-current' => $mine && $mine['title'] === $title])>
                                <td>{{ $title }}</td>
                                <td class="text-center">{{ $n($points) }}</td>
                                <td class="text-center">{{ $fmtPct($bonusFor($points)) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-3 overflow-x-auto">
                <table class="vp-table">
                    <thead><tr><th>Pontos Mínimos</th><th class="text-center">Bônus nas Skills</th></tr></thead>
                    <tbody>
                        @foreach (config('ot.loyalty.bonus') as [$min, $pct])
                            <tr><td>{{ $n($min) }}</td><td class="text-center">{{ $fmtPct($pct * $rules['multiplier']) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <p class="mt-3 text-[11px] text-[var(--text-muted)]">O bônus aumenta o progresso de todas as skills e do magic level, para todas as vocações. Ele é uma porcentagem do treino acumulado, então quem treinou mais ganha mais níveis com o mesmo bônus.</p>
        </x-panel>
    @endif
@endsection
