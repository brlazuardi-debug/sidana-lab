@extends('layouts.app')
@section('judul', 'Antrean Verifikasi')
@section('subjudul', 'Proposal yang menunggu keputusan Kemahasiswaan')
@section('konten')
    <div class="alert alert-info kecil">
        Prinsip <strong>pemisahan tugas</strong> (segregation of duties): Anda tidak dapat memverifikasi proposal
        dari organisasi Anda sendiri. Tombol aksi disembunyikan, dan server juga menolaknya melalui Policy.
    </div>
    @forelse ($antrean as $p)
        <div class="kartu">
            <div class="topbar">
                <div>
                    <h2><a href="{{ route('proposals.show', $p) }}">#{{ $p->id }} · {{ $p->judul }}</a></h2>
                    <div class="redup kecil">{{ $p->organisasi->nama }} · {{ $p->user->name }} · kegiatan {{ $p->tanggal_kegiatan->translatedFormat('d M Y') }}</div>
                </div>
                <div class="tebal">{{ rupiah($p->anggaran_diminta) }}</div>
            </div>
            <p class="kecil">{{ \Illuminate\Support\Str::limit($p->deskripsi, 300) }}</p>

            @if ($p->bolehDiverifikasi)
                <div class="grid grid-2">
                    <form method="POST" action="{{ route('verifikasi.setujui', $p) }}" data-konfirmasi="Setujui proposal #{{ $p->id }}?">
                        @csrf
                        <div class="field"><input type="text" name="catatan" placeholder="Catatan (opsional)" maxlength="1000"></div>
                        <button type="submit" class="tombol tombol-hijau">Setujui</button>
                    </form>
                    <form method="POST" action="{{ route('verifikasi.tolak', $p) }}" data-konfirmasi="Tolak proposal #{{ $p->id }}?">
                        @csrf
                        <div class="field"><input type="text" name="catatan" placeholder="Alasan penolakan (wajib)" required maxlength="1000"></div>
                        <button type="submit" class="tombol tombol-merah">Tolak</button>
                    </form>
                </div>
            @else
                <span class="badge badge-netral">Tidak dapat Anda verifikasi (konflik kepentingan)</span>
            @endif
        </div>
    @empty
        <div class="kartu kosong">Tidak ada proposal yang menunggu verifikasi. 🎉</div>
    @endforelse
@endsection
