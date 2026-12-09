<form method="POST" action="{{ route('account.profile') }}" class="mt-3 grid grid-cols-1 sm:grid-cols-3 gap-3">
    @csrf
    <x-field name="full_name" label="Nome Completo" icon="user" :value="old('full_name', $profile->full_name ?? '')" maxlength="80" required />
    <div>
        <label for="country" class="rt-label"><span class="flex items-center gap-1"><x-icon name="globe" class="w-3 h-3" />País</span></label>
        <select id="country" name="country" class="rt-input" required>
            <option value="">Selecione</option>
            @foreach (config('ot.countries') as $c)<option value="{{ $c }}" @selected(old('country', $profile->country ?? 'Brazil') === $c)>{{ $c }}</option>@endforeach
        </select>
        @error('country')<p class="mt-1 text-[11px] font-medium text-[var(--color-danger)]">{{ $message }}</p>@enderror
    </div>
    <x-field name="phone" label="Telefone" icon="phone" :value="old('phone', $profile->phone ?? '')" placeholder="+55 31 99999-9999" maxlength="24" />
    <p class="sm:col-span-3 text-[10px] text-[var(--text-muted)]">Depois de salvar, só será possível editar de novo em 30 dias.</p>
    <div class="sm:col-span-3 flex justify-center"><x-button size="sm">Salvar</x-button></div>
</form>
