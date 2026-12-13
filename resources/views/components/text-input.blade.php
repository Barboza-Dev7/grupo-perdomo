@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border-brand-border focus:border-brand-primary focus:ring-brand-primary rounded-md shadow-sm']) }}>
