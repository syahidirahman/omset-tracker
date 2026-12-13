@props(['active'])

@php
$classes = ($active ?? false)
            ? 'inline-flex items-center px-1 pt-1 h-full border-b-2 border-accent text-sm font-semibold text-ink focus:outline-none transition'
            : 'inline-flex items-center px-1 pt-1 h-full border-b-2 border-transparent text-sm font-medium text-ink-secondary hover:text-ink hover:border-line-strong focus:outline-none transition';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
