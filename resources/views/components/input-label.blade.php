@props(['value'])

<label {{ $attributes->merge(['class' => 'block text-xs font-semibold uppercase tracking-wider text-ink-secondary']) }}>
    {{ $value ?? $slot }}
</label>
