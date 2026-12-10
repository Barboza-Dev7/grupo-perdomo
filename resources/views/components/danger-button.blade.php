<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center px-4 py-2 bg-brand-white border border-brand-navy rounded-md font-semibold text-xs text-brand-navy uppercase tracking-widest hover:bg-brand-light active:bg-brand-light focus:outline-none focus:ring-2 focus:ring-brand-navy focus:ring-offset-2 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
