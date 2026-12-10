@props(['roles', 'worlds', 'multiWorld' => false, 'role' => null, 'memberWorlds' => null])
{{--
    Campos de cargo e mundos de um membro da equipe (usados ao adicionar e ao editar).

    Props:
    roles: [valor => nome] dos cargos
    worlds: Collection<App\Support\World> de todos os mundos
    multiWorld: false esconde a escolha de mundos (só existe um; o cargo vale em todos)
    role: cargo atual (valor), se houver
    memberWorlds: slugs dos mundos atuais; null = todos

    <x-admin.staff-role-fields :roles="$roles" :worlds="$worlds" :multi-world="$multiWorld" :role="$member->role->value" :member-worlds="$member->worlds" />
--}}
@php
    $allWorlds = (bool) old('all_worlds', $memberWorlds === null);
    $checkedWorlds = (array) old('worlds', $memberWorlds ?? []);
@endphp
<div {{ $attributes->class('space-y-3') }}>
    <x-form-select name="role" label="Cargo" icon="shield-user" :options="$roles" :selected="$role" placeholder="Escolha o cargo" mark="required" required />

    @if ($multiWorld)
        <div>
            <x-form.label>Mundos</x-form.label>
            <div class="space-y-1.5">
                <x-checkbox name="all_worlds" unchecked="0" :checked="$allWorlds" hint="Desmarque para limitar o cargo a alguns mundos.">
                    <strong>Todos os mundos</strong>
                </x-checkbox>
                <div class="grid grid-cols-2 gap-1.5 pl-5 sm:grid-cols-3">
                    @foreach ($worlds as $world)
                        <x-checkbox name="worlds[]" :value="$world->slug" :checked="in_array($world->slug, $checkedWorlds, true)">{{ $world->name }}</x-checkbox>
                    @endforeach
                </div>
            </div>
            <x-form.error name="worlds" />
            <p class="rt-hint">O limite por mundo vale para ver jogadores e banir. As outras permissões do cargo valem no site todo.</p>
        </div>
    @else
        <input type="hidden" name="all_worlds" value="1">
    @endif

    <x-field name="reason" label="Motivo" maxlength="255" mark="optional" hint="Fica no log de auditoria." />
</div>
