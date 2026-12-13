<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-surface hover:bg-subtle border border-line hover:border-line-strong text-ink rounded-lg font-semibold text-sm focus:outline-none focus:ring-2 focus:ring-accent/30 focus:ring-offset-2 focus:ring-offset-surface disabled:opacity-50 transition']) }}>
    {{ $slot }}
</button>
