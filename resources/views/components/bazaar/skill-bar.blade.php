@props(['name', 'level', 'percent' => 0, 'magic' => false])
{{--
    Props:
    name: nome da skill
    level: nível atual
    percent: progresso para o próximo nível (0–100)
    magic: barra azul (Magic Level); as outras são verdes

    Linha (<tr>) de skill com barra de progresso, dentro de <x-bazaar.stats>.

    <x-bazaar.stats>
        <x-bazaar.skill-bar name="Sword Fighting" :level="98" :percent="41.27" />
        <x-bazaar.skill-bar name="Magic Level" :level="12" :percent="3.5" magic />
    </x-bazaar.stats>
--}}
<tr {{ $attributes->class(['bz-skill', 'is-magic' => $magic]) }}>
    <td>{{ $name }}</td>
    <td class="w-10 text-right font-semibold">{{ $level }}</td>
    <td class="w-20"><span class="bz-skill-bar" role="progressbar" aria-label="{{ $name }}: progresso para o próximo nível" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100"><span style="width: {{ $percent }}%"></span></span></td>
    <td class="w-12 text-right text-[9px] text-muted"><x-number :value="$percent" :decimals="2" />%</td>
</tr>
