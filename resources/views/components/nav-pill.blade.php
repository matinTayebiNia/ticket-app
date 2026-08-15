@props(['href', 'active' => false])
<a
    href="{{ $href }}"
    {{ $attributes->merge(['class' => 'nav-pill ' . ($active ? 'nav-pill-active' : 'nav-pill-inactive')]) }}
>{{ $slot }}</a>
