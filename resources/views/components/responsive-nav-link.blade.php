@props(['active'])

@php
$classes = ($active ?? false)
            ? 'block w-full ps-3 pe-4 py-2 border-l-4 border-brand-emerald text-start text-base font-medium text-brand-action bg-brand-tint focus:outline-none focus:text-brand-navy focus:bg-brand-tint focus:border-brand-action transition duration-150 ease-in-out'
            : 'block w-full ps-3 pe-4 py-2 border-l-4 border-transparent text-start text-base font-medium text-brand-slate hover:text-brand-navy hover:bg-brand-light hover:border-brand-border focus:outline-none focus:text-brand-navy focus:bg-brand-light focus:border-brand-border transition duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
