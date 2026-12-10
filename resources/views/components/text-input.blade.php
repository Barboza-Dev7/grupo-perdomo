@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border-brand-border focus:border-brand-emerald focus:ring-brand-emerald rounded-md shadow-sm']) }}>
