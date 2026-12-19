<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul') · SiDana-Kampus</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body>
<div class="tamu">
    <div class="tamu-kartu">
        <div class="brand">
            <div class="brand-logo">SD</div>
            <div>SiDana-Kampus<small>Portal Dana Kegiatan Mahasiswa</small></div>
        </div>
        @include('partials.flash')
        @yield('konten')
    </div>
</div>
</body>
</html>
