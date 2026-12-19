{{--
  [KEAMANAN – P9 XSS] Semua output memakai {{ }} yang otomatis menjalankan
  htmlspecialchars(). Karakter < > " ' & diubah menjadi entitas HTML sehingga
  input pengguna tampil sebagai TEKS, tidak dieksekusi sebagai HTML/JS.
  Hindari {!! !!} untuk data yang berasal dari pengguna.
--}}
@if (session('sukses'))
    <div class="alert alert-sukses">{{ session('sukses') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-galat">
        <strong>Terjadi kesalahan:</strong>
        <ul>
            @foreach ($errors->all() as $pesan)
                <li>{{ $pesan }}</li>
            @endforeach
        </ul>
    </div>
@endif
