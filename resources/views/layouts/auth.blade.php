<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masuk — E-Bezetting PSDKP Cilacap')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 p-3"
      style="background: linear-gradient(135deg, #0f2c59 0%, #1e3a5f 55%, #0d9488 100%);">
    <main class="w-100" style="max-width: 440px;">
        @yield('content')
    </main>
</body>
</html>
