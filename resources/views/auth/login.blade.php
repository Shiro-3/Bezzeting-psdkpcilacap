@extends('layouts.auth')

@section('title', 'Masuk — E-Bezetting PSDKP Cilacap')

@section('content')
<div class="surface-card p-4 p-sm-5 shadow-lg border-0">
    <div class="text-center mb-4">
        <img src="{{ asset('images/logo_PSDKP.png') }}"
            alt="Logo Pangkalan PSDKP Cilacap"
            class="auth-logo mb-3"
            width="72" height="72">
        <h1 class="h4 fw-bold mb-1" style="color: #0f2c59;">E-Bezetting PSDKP Cilacap</h1>
        <p class="text-muted small mb-0">Sistem Informasi Kepegawaian &amp; Analisis Bezetting</p>
    </div>

    <x-alert />

    <form action="{{ route('login.store') }}" method="POST">
        @csrf

        <div class="mb-3">
            <label for="email" class="form-label fw-semibold">Email</label>
            <input type="email"
                   id="email"
                   name="email"
                   class="form-control"
                   value="{{ old('email') }}"
                   autocomplete="username"
                   autocorrect="off"
                   autocapitalize="none"
                   spellcheck="false"
                   required
                   autofocus
                   data-error="email-error">
            <div id="email-error" class="field-error-msg">Masukkan alamat email yang valid.</div>
        </div>

        <div class="mb-3">
            <label for="password" class="form-label fw-semibold">Kata Sandi</label>
            <div class="input-group">
                <input type="password"
                       id="password"
                       name="password"
                       class="form-control"
                       autocomplete="current-password"
                       required
                       data-error="password-error">
                <button type="button"
                        class="btn btn-outline-secondary"
                        data-toggle-password="password"
                        aria-pressed="false"
                        aria-label="Tampilkan atau sembunyikan kata sandi">
                    <i class="bi bi-eye" aria-hidden="true"></i>
                </button>
            </div>
            <div id="password-error" class="field-error-msg">Kata sandi wajib diisi.</div>
        </div>

        <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" id="remember" name="remember" value="1">
            <label class="form-check-label small" for="remember">Ingat sesi saya di perangkat ini</label>
        </div>

        <button type="submit" class="btn btn-navy w-100 py-2 fw-semibold">
            <i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i>
            Masuk ke Aplikasi
        </button>
    </form>

    <div class="border-top mt-4 pt-3 text-center">
        <p class="small text-muted mb-0">
            Pangkalan PSDKP Cilacap
        </p>
    </div>
</div>
@endsection
