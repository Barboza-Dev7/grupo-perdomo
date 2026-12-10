@props(['active'])

@php
$classes = ($active ?? false)
            ? 'inline-flex items-center px-1 pt-1 border-b-2 border-brand-bright text-sm font-medium leading-5 text-brand-white focus:outline-none focus:border-brand-bright transition duration-150 ease-in-out'
            : 'inline-flex items-center px-1 pt-1 border-b-2 border-transparent text-sm font-medium leading-5 text-brand-light hover:text-brand-white hover:border-brand-bright focus:outline-none focus:text-brand-white focus:border-brand-bright transition duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
