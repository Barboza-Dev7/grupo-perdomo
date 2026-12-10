@props(['messages'])

@if ($messages)
    <ul {{ $attributes->merge(['class' => 'border-s-2 border-brand-navy ps-2 text-sm font-semibold text-brand-navy space-y-1']) }}>
        @foreach ((array) $messages as $message)
            <li>{{ $message }}</li>
        @endforeach
    </ul>
@endif
