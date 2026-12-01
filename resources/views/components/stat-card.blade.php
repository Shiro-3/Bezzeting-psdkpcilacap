@props([
    'label',
    'value',
    'icon' => 'bi-bar-chart',
    'tone' => 'primary',
    'hint' => null,
])

@php
    $tones = [
        'primary' => ['bg' => '#e0e7ff', 'fg' => '#0f2c59'],
        'teal' => ['bg' => '#ccfbf1', 'fg' => '#0f766e'],
        'info' => ['bg' => '#e0f2fe', 'fg' => '#0369a1'],
        'success' => ['bg' => '#dcfce7', 'fg' => '#15803d'],
        'warning' => ['bg' => '#fef3c7', 'fg' => '#b45309'],
        'danger' => ['bg' => '#fee2e2', 'fg' => '#b91c1c'],
    ];
    $style = $tones[$tone] ?? $tones['primary'];
@endphp

<div class="stat-card d-flex align-items-start justify-content-between gap-3">
    <div class="min-w-0">
        <div class="stat-label">{{ $label }}</div>
        <div class="stat-value mt-1">{{ $value }}</div>
        @if ($hint)
            <div class="small text-muted mt-1">{{ $hint }}</div>
        @endif
    </div>
    <div class="stat-icon" style="background-color: {{ $style['bg'] }}; color: {{ $style['fg'] }};" aria-hidden="true">
        <i class="bi {{ $icon }}"></i>
    </div>
</div>
