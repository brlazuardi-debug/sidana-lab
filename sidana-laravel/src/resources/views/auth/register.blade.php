@extends('layouts.guest')
@section('judul', 'Registrasi')
@section('konten')
    <h2>Registrasi Mahasiswa</h2>
    {{-- Form hanya berisi field yang memang boleh diisi pendaftar.
         Menambah field "role" lewat DevTools tidak berpengaruh karena
         server hanya memakai $request->validated(). --}}
    <form method="POST" action="{{ route('register') }}">
        @csrf
        <div class="field">
            <label for="name">Nama lengkap</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required>
        </div>
        <div class="field">
            <label for="nim">NIM</label>
            <input id="nim" type="text" name="nim" value="{{ old('nim') }}" required inputmode="numeric">
        </div>
        <div class="field">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required>
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input id="password" type="password" name="password" required autocomplete="new-password">
            <div class="bantuan">Minimal 8 karakter, mengandung huruf dan angka.</div>
        </div>
        <div class="field">
            <label for="password_confirmation">Ulangi password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required>
        </div>
        <button type="submit" class="tombol">Daftar</button>
        <span class="kecil redup">&nbsp; Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></span>
    </form>
@endsection
