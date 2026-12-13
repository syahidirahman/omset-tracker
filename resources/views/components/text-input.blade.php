@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'rounded-lg border border-line bg-surface text-ink placeholder:text-ink-muted shadow-xs focus:border-accent focus:ring-2 focus:ring-accent/20 disabled:opacity-60 transition']) }}>
