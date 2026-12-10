@props(['href', 'active' => false, 'count' => null, 'alert' => false])
{{--
    Atalho de filtro em forma de pílula, com contador opcional.

    Props:
    href: link do filtro
    active: filtro em uso
    count: número ao lado do texto (opcional)
    alert: destaca em vermelho quando há algo pedindo atenção (ex.: pagos sem crédito)

    <x-admin.chip :href="route('admin.payments', ['status' => 'paid'])" :active="$status === 'paid'" :count="182">Pagos</x-admin.chip>
--}}
<a href="{{ $href }}" @if ($active) aria-current="page" @endif {{ $attributes->class(['rt-admin-chip', 'is-alert' => $alert && $count]) }}>
    {{ $slot }}@if ($count !== null)<span class="rt-admin-chip-count">{{ number_format($count, 0, ',', '.') }}</span>@endif
</a>
