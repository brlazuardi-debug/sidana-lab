<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('kode') · SiDana-Kampus</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
{{-- [KEAMANAN – P9] Halaman error generik: TIDAK menampilkan stack trace,
     path file, query SQL, atau variabel environment. Detail teknis hanya
     masuk ke storage/logs/laravel.log. --}}
<div class="error-halaman">
    <div class="error-kode">@yield('kode')</div>
    <h1>@yield('pesan')</h1>
    <p class="redup">@yield('keterangan')</p>
    <p><a href="{{ url('/') }}" class="tombol">Kembali ke Beranda</a></p>
</div>
</body>
</html>
