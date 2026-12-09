@props(['code'])
{{-- Bandeiras do seletor de idioma (EN / PT / ES), 20x14 --}}
<svg xmlns="http://www.w3.org/2000/svg" width="20" height="14" viewBox="0 0 20 14" aria-hidden="true" {{ $attributes }}>
@if ($code === 'pt')
    <rect width="20" height="14" fill="#229e45"/><path d="M10 1.6 18 7l-8 5.4L2 7z" fill="#f8e509"/><circle cx="10" cy="7" r="3.1" fill="#2b3990"/><path d="M7.1 6.2c2-.4 4.3 0 5.8 1.1" stroke="#fff" stroke-width=".5" fill="none"/>
@elseif ($code === 'es')
    <rect width="20" height="14" fill="#c60b1e"/><rect y="3.5" width="20" height="7" fill="#ffc400"/>
@else
    <rect width="20" height="14" fill="#fff"/><g fill="#b22234"><rect width="20" height="1.1"/><rect y="2.15" width="20" height="1.1"/><rect y="4.3" width="20" height="1.1"/><rect y="6.45" width="20" height="1.1"/><rect y="8.6" width="20" height="1.1"/><rect y="10.75" width="20" height="1.1"/><rect y="12.9" width="20" height="1.1"/></g><rect width="9" height="7.5" fill="#3c3b6e"/>
@endif
</svg>
