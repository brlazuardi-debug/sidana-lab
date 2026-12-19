<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{-- Token CSRF untuk form; Blade @csrf menyisipkan input tersembunyi _token. --}}
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('judul', 'Dashboard') · SiDana-Kampus</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body>
<div class="pita-lab">Lingkungan praktikum Keamanan Siber Perangkat Lunak · SiDana-Kampus <strong>versi aman</strong></div>
@php($u = auth()->user())
<div class="app">
    <aside class="sidebar">
        <div class="brand">
            <div class="brand-logo">SD</div>
            <div>SiDana-Kampus<small>Dana Kegiatan Mahasiswa</small></div>
        </div>
        <nav class="nav">
            <a href="{{ route('dashboard') }}" @class(['aktif' => request()->routeIs('dashboard')])>Dashboard</a>
            <a href="{{ route('proposals.index') }}" @class(['aktif' => request()->routeIs('proposals.*')])>Proposal</a>
            <a href="{{ route('pengumuman.index') }}" @class(['aktif' => request()->routeIs('pengumuman.*')])>Pengumuman</a>
            <a href="{{ route('dompet.index') }}" @class(['aktif' => request()->routeIs('dompet.*')])>Dompet Insentif</a>

            @if ($u->hasRole('verifikator'))
                <div class="nav-judul">Kemahasiswaan</div>
                <a href="{{ route('verifikasi.index') }}" @class(['aktif' => request()->routeIs('verifikasi.*')])>Antrean Verifikasi</a>
            @endif
            @if ($u->hasRole('keuangan'))
                <div class="nav-judul">Keuangan</div>
                <a href="{{ route('pencairan.index') }}" @class(['aktif' => request()->routeIs('pencairan.*')])>Pencairan Dana</a>
            @endif
            @if ($u->isAdmin())
                <div class="nav-judul">Administrasi</div>
                <a href="{{ route('admin.users.index') }}" @class(['aktif' => request()->routeIs('admin.users.*')])>Pengguna</a>
                <a href="{{ route('admin.audit.index') }}" @class(['aktif' => request()->routeIs('admin.audit.*')])>Audit Log</a>
            @endif

            <div class="nav-judul">Akun</div>
            <a href="{{ route('profil.edit') }}" @class(['aktif' => request()->routeIs('profil.*')])>Profil &amp; PIN</a>
            <a href="{{ route('token.index') }}" @class(['aktif' => request()->routeIs('token.*')])>Token API</a>
        </nav>
    </aside>

    <main class="utama">
        <div class="topbar">
            <div>
                <h1>@yield('judul', 'Dashboard')</h1>
                <div class="redup kecil">@yield('subjudul')</div>
            </div>
            <div class="pengguna">
                <div class="avatar">{{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}</div>
                <div>
                    <div class="tebal">{{ $u->name }}</div>
                    <div class="redup kecil">{{ ucfirst($u->role) }}@if ($u->organisasi) · {{ $u->organisasi->singkatan }}@endif</div>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button type="submit" class="tombol tombol-garis tombol-kecil">Keluar</button>
                </form>
            </div>
        </div>

        @include('partials.flash')
        @yield('konten')
    </main>
</div>
</body>
</html>
