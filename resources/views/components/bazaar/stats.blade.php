@props(['rows' => []])
{{--
    Props:
    rows: [rótulo => valor]; inteiros saem com separador de milhar

    Caixa de estatísticas da página de detalhes do Char Bazaar: rótulo à esquerda, valor à direita.
    Sem rows, use <tr> no slot (ex.: linhas de <x-bazaar.skill-bar>).

    <x-bazaar.stats :rows="['Pontos de Vida' => 10055, 'Bênçãos' => '6/8']" />
--}}
<div {{ $attributes->class('bz-stats') }}>
    <x-table>
        <tbody>
            @foreach ($rows as $label => $value)
                <tr><td>{{ $label }}</td><td class="text-right font-semibold">{{ is_int($value) ? App\Support\DisplayNumber::format($value) : $value }}</td></tr>
            @endforeach
            {{ $slot }}
        </tbody>
    </x-table>
</div>
