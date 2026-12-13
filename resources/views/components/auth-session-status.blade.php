@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'rounded-lg border border-accent/30 bg-accent-soft px-3.5 py-2.5 font-medium text-xs text-accent']) }}>
        {{ $status }}
    </div>
@endif
