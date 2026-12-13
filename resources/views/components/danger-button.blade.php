<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-danger hover:opacity-90 text-white rounded-lg font-semibold text-sm focus:outline-none focus:ring-2 focus:ring-danger/40 focus:ring-offset-2 focus:ring-offset-surface disabled:opacity-50 transition']) }}>
    {{ $slot }}
</button>
