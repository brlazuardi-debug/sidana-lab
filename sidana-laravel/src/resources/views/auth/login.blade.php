@extends('layouts.guest')
@section('judul', 'Masuk')
@section('konten')
    <h2>Masuk ke akun Anda</h2>
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <div class="field">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input id="password" type="password" name="password" required autocomplete="current-password">
        </div>
        <label class="cek"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
        <button type="submit" class="tombol">Masuk</button>
        <span class="kecil redup">&nbsp; Belum punya akun? <a href="{{ route('register') }}">Daftar</a></span>
    </form>

    <div class="akun-demo">
        <strong>Akun latihan</strong> (password semua: <code>Sidana2026</code>)
        <table>
            <tr><td>budi@sidana.test</td><td>Mahasiswa · HIMA-IF</td></tr>
            <tr><td>siti@sidana.test</td><td>Mahasiswa · UKM Robotika</td></tr>
            <tr><td>verifikator@sidana.test</td><td>Verifikator</td></tr>
            <tr><td>keuangan@sidana.test</td><td>Bagian Keuangan</td></tr>
            <tr><td>admin@sidana.test</td><td>Admin</td></tr>
        </table>
    </div>
@endsection
