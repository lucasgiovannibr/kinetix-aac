@props(['filters', 'clearLabel' => 'Limpar filtros'])
{{--
    Props:
    filters: filtros em uso, cada um ['label' => 'Nível: 100 a 200', 'params' => ['level_min', 'level_max']]
             (params = o que sai da URL ao remover esse filtro)
    clear-label: texto do link que tira todos (aparece com 2+ filtros)

    Etiquetas dos filtros ativos de uma lista; o ✕ de cada uma tira só aquele filtro (volta para a página 1).
    Monte a lista no controller ou em app/Support (ex.: Bazaar::activeFilters($f)). Sem filtros, não mostra nada.

    <x-filter-chips :filters="[['label' => 'Vocação: Druid', 'params' => ['vocation']]]" />
--}}
@if ($filters)
    <div {{ $attributes->class('rt-filter-chips') }} aria-label="Filtros em uso" role="group">
        @foreach ($filters as $filter)
            <a href="{{ request()->fullUrlWithoutQuery([...$filter['params'], 'page']) }}" class="rt-filter-chip" aria-label="Remover filtro {{ $filter['label'] }}">{{ $filter['label'] }}<x-icon name="x" class="w-3 h-3" /></a>
        @endforeach
        @if (count($filters) > 1)
            <a href="{{ request()->fullUrlWithoutQuery([...collect($filters)->pluck('params')->flatten()->all(), 'page']) }}" class="rt-search-bar-clear">{{ $clearLabel }}</a>
        @endif
    </div>
@endif
