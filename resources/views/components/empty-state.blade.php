@props([
    'title' => 'Belum ada data',
    'description' => 'Data tidak ditemukan atau belum ditambahkan.',
    'icon' => 'bi-inbox',
])

<div class="text-center py-5 px-3">
    <div class="mb-2 text-muted" style="font-size: 2.25rem;" aria-hidden="true">
        <i class="bi {{ $icon }}"></i>
    </div>
    <h3 class="h6 fw-semibold mb-1">{{ $title }}</h3>
    <p class="text-muted small mb-3">{{ $description }}</p>
    {{ $slot }}
</div>
