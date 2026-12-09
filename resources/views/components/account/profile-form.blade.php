@props(['profile' => null])
{{--
    Props:
    profile: dados atuais do perfil (ou null no primeiro preenchimento)

    Formulário de dados pessoais da conta (nome, país, telefone, data de nascimento).

    <x-account.profile-form :profile="$profile" />
--}}
<form {{ $attributes }} method="POST" action="{{ route('account.profile') }}" class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
    @csrf
    <x-field name="full_name" label="Nome Completo" icon="user" :value="old('full_name', $profile->full_name ?? '')" maxlength="80" required />
    <x-form-select name="country" label="País" icon="globe" :options="config('ot.countries')" :selected="$profile->country ?? 'Brazil'" placeholder="Selecione" required />
    <x-field name="phone" label="Telefone" icon="phone" :value="old('phone', $profile->phone ?? '')" placeholder="+55 31 99999-9999" maxlength="24" />
    <x-field name="birth_date" type="date" label="Data de Nascimento" icon="calendar" :value="old('birth_date', $profile->birth_date ?? '')" max="{{ now()->subDay()->toDateString() }}" />
    <p class="sm:col-span-2 text-[10px] text-muted">Depois de salvar, só será possível editar de novo em 30 dias.</p>
    <div class="sm:col-span-2 flex justify-center"><x-button size="sm">Salvar</x-button></div>
</form>
