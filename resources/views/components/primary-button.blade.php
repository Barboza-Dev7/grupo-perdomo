<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center px-4 py-2 bg-brand-action border border-transparent rounded-md font-semibold text-xs text-brand-white uppercase tracking-widest hover:bg-brand-navy focus:bg-brand-navy active:bg-brand-navy focus:outline-none focus:ring-2 focus:ring-brand-emerald focus:ring-offset-2 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
