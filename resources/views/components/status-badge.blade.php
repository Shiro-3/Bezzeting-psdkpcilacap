@props([
    'variant' => 'secondary',
    'text',
    'icon' => null,
])

@php
    $map = [
        'success' => 'text-bg-success',
        'danger' => 'text-bg-danger',
        'warning' => 'text-bg-warning',
        'info' => 'text-bg-info',
        'primary' => 'bg-navy',
        'secondary' => 'text-bg-secondary',
        'teal' => 'text-bg-teal',
    ];
    $cls = $map[$variant] ?? 'text-bg-secondary';
@endphp

<span {{ $attributes->merge(['class' => "badge rounded-pill {$cls} d-inline-flex align-items-center gap-1 fw-semibold"]) }}
      @if ($variant === 'teal') style="background-color: #0d9488; color: #fff;" @endif>
    @if ($icon)
        <i class="bi {{ $icon }}" aria-hidden="true"></i>
    @endif
    <span>{{ $text }}</span>
</span>
