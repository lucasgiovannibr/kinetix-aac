@props(['vocation' => null, 'level' => null, 'world' => null])
{{--
    Props:
    vocation: nome da vocação ou o número dela no jogo (0 = Nenhuma, 1 = Sorcerer...); opcional
    level: level do personagem; opcional
    world: nome do mundo; opcional

    Linha "Elder Druid · Level 241 · OTServBR-Global", sempre na mesma ordem e com o mesmo separador.
    Só mostra as partes informadas. O <span> aceita class (ex.: "text-[10px] text-muted").

    <x-character.summary :vocation="$player->vocation_name" :level="$player->level" :world="$world" class="text-[10px] text-muted" />
    <x-character.summary :vocation="$a->vocation" :level="$a->level" />
    <x-character.summary :level="$invite->level" />
--}}
@php
    $vocationName = is_int($vocation) || (is_string($vocation) && ctype_digit($vocation)) ? (config('ot.vocations')[(int) $vocation] ?? null) : $vocation;
    $parts = array_filter([$vocationName, $level !== null ? 'Level '.App\Support\DisplayNumber::format($level) : null, $world], fn ($part) => $part !== null && $part !== '');
@endphp
<span {{ $attributes }}>{{ implode(' · ', $parts) }}</span>
