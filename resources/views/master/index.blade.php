@extends('layouts.app')

@section('title', $meta['title'].' — Master Data')

@section('breadcrumb')
    <li class="breadcrumb-item">Master Data</li>
    <li class="breadcrumb-item active" aria-current="page">{{ $meta['title'] }}</li>
@endsection

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1" style="color: #0f2c59;">{{ $meta['title'] }}</h1>
        <p class="text-muted small mb-0">Pengelolaan data referensi sistem.</p>
    </div>
    <button type="button" class="btn btn-navy btn-sm" data-dialog-open="master-create-dialog">
        <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Tambah Data
    </button>
</div>

{{-- Switcher Tab Master Data --}}
<div class="surface-card mb-3">
    <nav class="ebz-tablist" aria-label="Kategori Master Data">
        @foreach ($types as $key => $info)
            <a href="{{ route('master.index', ['type' => $key]) }}"
               class="ebz-tab text-decoration-none"
               @if ($key === $type) aria-selected="true" aria-current="page" @endif>
                {{ $info['title'] }}
            </a>
        @endforeach
    </nav>
</div>

<div class="surface-card p-3 mb-3">
    <search>
        <form action="{{ route('master.index', ['type' => $type]) }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label for="master-search" class="form-label small fw-semibold">Cari {{ $meta['code_label'] }} / {{ $meta['name_label'] }}</label>
                <input type="search" id="master-search" name="q" class="form-control form-control-sm" value="{{ request('q') }}" placeholder="Ketik kata kunci...">
            </div>
            <div class="col-md-3">
                <label for="master-status" class="form-label small fw-semibold">Status</label>
                <select id="master-status" name="status" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    <option value="active" @selected(request('status') === 'active')>Aktif</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-navy btn-sm">
                    <i class="bi bi-search me-1" aria-hidden="true"></i> Terapkan
                </button>
                <a href="{{ route('master.index', ['type' => $type]) }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </search>
</div>

<div class="surface-card p-3">
    @if ($items->isEmpty())
        <x-empty-state title="Belum ada data {{ $meta['title'] }}"
                       description="Klik tombol Tambah Data di atas untuk mulai mengisi referensi." />
    @else
        <div tabindex="0" role="region" aria-label="Tabel {{ $meta['title'] }}" class="table-wrapper">
            <table>
                <thead>
                <tr>
                    <th style="width: 60px;">No</th>
                    <th>{{ $meta['code_label'] }}</th>
                    <th>{{ $meta['name_label'] }}</th>
                    @if ($meta['extra_col'] === 'keterangan')
                        <th>Keterangan</th>
                    @elseif ($meta['extra_col'] === 'urutan')
                        <th class="text-end">Urutan</th>
                    @endif
                    <th class="text-center">Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($items as $idx => $item)
                    @php
                        $codeVal = $item->{$meta['code_col']};
                        $nameVal = $item->{$meta['name_col']};
                        $payload = [
                            'code' => $codeVal,
                            'name' => $nameVal,
                            'extra' => $meta['extra_col'] === 'keterangan' ? $item->keterangan : '',
                            'urutan' => $meta['extra_col'] === 'urutan' ? $item->urutan : 0,
                            'is_active' => $item->is_active,
                        ];
                    @endphp
                    <tr>
                        <td>{{ $items->firstItem() + $idx }}</td>
                        <td class="fw-semibold">{{ $codeVal }}</td>
                        <td>{{ $nameVal }}</td>
                        @if ($meta['extra_col'] === 'keterangan')
                            <td class="text-muted">{{ $item->keterangan ?? '-' }}</td>
                        @elseif ($meta['extra_col'] === 'urutan')
                            <td class="text-end">{{ $item->urutan }}</td>
                        @endif
                        <td class="text-center">
                            @if ($item->is_active)
                                <x-status-badge variant="success" text="Aktif" />
                            @else
                                <x-status-badge variant="secondary" text="Nonaktif" />
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            <button type="button"
                                    class="btn btn-sm btn-outline-primary"
                                    data-edit-modal="master-edit-dialog"
                                    data-action="{{ route('master.update', ['type' => $type, 'id' => $item->id]) }}"
                                    data-payload='@json($payload)'>
                                <i class="bi bi-pencil" aria-hidden="true"></i> Edit
                            </button>
                            <form action="{{ route('master.destroy', ['type' => $type, 'id' => $item->id]) }}"
                                  method="POST"
                                  class="d-inline"
                                  data-confirm="Hapus atau nonaktifkan data {{ $nameVal }}?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                    <i class="bi bi-trash" aria-hidden="true"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $items->links('pagination::bootstrap-5') }}</div>
    @endif
</div>

{{-- Native <dialog> Tambah Master --}}
<dialog id="master-create-dialog" class="ebz-dialog" aria-labelledby="master-create-title" closedby="any">
    <form action="{{ route('master.store', ['type' => $type]) }}" method="POST" class="p-4">
        @csrf
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 id="master-create-title" class="h5 fw-bold mb-0">Tambah {{ $meta['title'] }}</h1>
            <button type="button" class="btn-close" data-dialog-close aria-label="Tutup"></button>
        </div>

        <div class="mb-3">
            <label for="create-code" class="form-label fw-semibold">{{ $meta['code_label'] }} <span class="text-danger">*</span></label>
            <input type="text" id="create-code" name="code" class="form-control" required autofocus>
        </div>

        <div class="mb-3">
            <label for="create-name" class="form-label fw-semibold">{{ $meta['name_label'] }} <span class="text-danger">*</span></label>
            <input type="text" id="create-name" name="name" class="form-control" required>
        </div>

        @if ($meta['extra_col'] === 'keterangan')
            <div class="mb-3">
                <label for="create-extra" class="form-label fw-semibold">Keterangan</label>
                <input type="text" id="create-extra" name="extra" class="form-control">
            </div>
        @elseif ($meta['extra_col'] === 'urutan')
            <div class="mb-3">
                <label for="create-urutan" class="form-label fw-semibold">Urutan</label>
                <input type="number" id="create-urutan" name="urutan" class="form-control" value="0" min="0">
            </div>
        @endif

        <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" id="create-active" name="is_active" value="1" checked>
            <label class="form-check-label" for="create-active">Status Aktif</label>
        </div>

        <div class="d-flex justify-content-end gap-2">
            <button type="button" class="btn btn-outline-secondary" data-dialog-close>Batal</button>
            <button type="submit" class="btn btn-navy">Simpan</button>
        </div>
    </form>
</dialog>

{{-- Native <dialog> Edit Master --}}
<dialog id="master-edit-dialog" class="ebz-dialog" aria-labelledby="master-edit-title" closedby="any">
    <form action="" method="POST" class="p-4">
        @csrf
        @method('PUT')
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 id="master-edit-title" class="h5 fw-bold mb-0">Edit {{ $meta['title'] }}</h1>
            <button type="button" class="btn-close" data-dialog-close aria-label="Tutup"></button>
        </div>

        <div class="mb-3">
            <label for="edit-code" class="form-label fw-semibold">{{ $meta['code_label'] }} <span class="text-danger">*</span></label>
            <input type="text" id="edit-code" name="code" class="form-control" required>
        </div>

        <div class="mb-3">
            <label for="edit-name" class="form-label fw-semibold">{{ $meta['name_label'] }} <span class="text-danger">*</span></label>
            <input type="text" id="edit-name" name="name" class="form-control" required>
        </div>

        @if ($meta['extra_col'] === 'keterangan')
            <div class="mb-3">
                <label for="edit-extra" class="form-label fw-semibold">Keterangan</label>
                <input type="text" id="edit-extra" name="extra" class="form-control">
            </div>
        @elseif ($meta['extra_col'] === 'urutan')
            <div class="mb-3">
                <label for="edit-urutan" class="form-label fw-semibold">Urutan</label>
                <input type="number" id="edit-urutan" name="urutan" class="form-control" min="0">
            </div>
        @endif

        <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" id="edit-active" name="is_active" value="1">
            <label class="form-check-label" for="edit-active">Status Aktif</label>
        </div>

        <div class="d-flex justify-content-end gap-2">
            <button type="button" class="btn btn-outline-secondary" data-dialog-close>Batal</button>
            <button type="submit" class="btn btn-navy">Perbarui</button>
        </div>
    </form>
</dialog>
@endsection
