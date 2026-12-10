@props(['name', 'external' => false])
{{--
    Props:
    name: nome do personagem (vira o link para a página dele)
    external: abre em outra aba (painel da equipe)

    Link para a página de um personagem. Sem slot, o texto é o próprio nome.

    <x-character.link :name="$player->name" />
    <x-character.link :name="$k->killer" class="font-semibold" />
    <x-character.link :name="$c->name" external />
--}}
<a {{ $attributes->class('rt-link')->merge(['href' => route('characters', ['name' => $name]), 'target' => $external ? '_blank' : null, 'rel' => $external ? 'noopener' : null]) }}>{{ $slot->isEmpty() ? $name : $slot }}</a>
