<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center px-4 py-2 bg-brand-white border border-brand-border rounded-md font-semibold text-xs text-brand-navy uppercase tracking-widest shadow-sm hover:bg-brand-light focus:outline-none focus:ring-2 focus:ring-brand-emerald focus:ring-offset-2 disabled:opacity-25 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
