@props(['options' => null, 'selected' => null, 'placeholder' => null])
{{--
    Props:
    options: [valor => rótulo]; ou passe <option> no slot
    placeholder: primeira opção com value="" (ex.: "Todas as Categorias")

    Select compacto dos filtros.

    <x-select name="status" :options="$statuses" :selected="$status" placeholder="Todos os Status" />
    <x-select disabled title="O servidor tem um único mundo"><option>{{ $world }}</option></x-select>
--}}
<select {{ $attributes->class('rt-control') }}>
    @if ($placeholder !== null)<option value="">{{ $placeholder }}</option>@endif
    @foreach ($options ?? [] as $value => $label)
        <option value="{{ $value }}" @selected((string) $selected === (string) $value)>{{ $label }}</option>
    @endforeach
    {{ $slot }}
</select>
