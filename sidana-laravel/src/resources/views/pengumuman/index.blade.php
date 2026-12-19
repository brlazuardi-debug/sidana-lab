@extends('layouts.app')
@section('judul', 'Papan Pengumuman')
@section('subjudul', 'Informasi resmi dari Kemahasiswaan')
@section('konten')
    @can('kelola-pengumuman')
        <div class="kartu">
            <h2>Tulis Pengumuman</h2>
            <form method="POST" action="{{ route('pengumuman.store') }}">
                @csrf
                <div class="field">
                    <label for="judul">Judul</label>
                    <input id="judul" type="text" name="judul" value="{{ old('judul') }}" required maxlength="150">
                </div>
                <div class="field">
                    <label for="isi">Isi</label>
                    <textarea id="isi" name="isi" required maxlength="5000">{{ old('isi') }}</textarea>
                    <div class="bantuan">Teks biasa. Tag HTML akan ditampilkan apa adanya (tidak dijalankan).</div>
                </div>
                <button type="submit" class="tombol">Terbitkan</button>
            </form>
        </div>
    @endcan

    @forelse ($daftar as $p)
        <div class="kartu">
            <div class="topbar">
                <div>
                    <h2>{{ $p->judul }}</h2>
                    <div class="redup kecil">{{ $p->user->name }} · {{ $p->created_at->translatedFormat('d F Y H:i') }}</div>
                </div>
                @can('kelola-pengumuman')
                    <form method="POST" action="{{ route('pengumuman.destroy', $p) }}" data-konfirmasi="Hapus pengumuman ini?">
                        @csrf @method('DELETE')
                        <button type="submit" class="tombol tombol-garis tombol-kecil">Hapus</button>
                    </form>
                @endcan
            </div>
            {{-- [KEAMANAN – P9 Stored XSS] Isi di-escape dengan e() sebelum nl2br. --}}
            <div class="pengumuman-isi">{!! nl2br(e($p->isi)) !!}</div>
        </div>
    @empty
        <div class="kartu kosong">Belum ada pengumuman.</div>
    @endforelse
    <div class="paginasi">{{ $daftar->links() }}</div>
@endsection
