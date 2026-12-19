@extends('layouts.app')
@section('judul', 'Dashboard')
@section('subjudul', 'Ringkasan pengajuan dan serapan dana kegiatan')
@section('konten')
    @if (auth()->user()->hasRole('mahasiswa') && ! auth()->user()->organisasi_id)
        <div class="alert alert-kuning">Akun Anda belum terhubung ke organisasi. Hubungi admin agar dapat mengajukan proposal.</div>
    @endif

    <div class="grid grid-4">
        <div class="stat"><div class="redup kecil">Total pengajuan</div><div class="angka">{{ $statistik['total'] }}</div></div>
        <div class="stat kuning"><div class="redup kecil">Menunggu verifikasi</div><div class="angka">{{ $statistik['menunggu'] }}</div></div>
        <div class="stat ungu"><div class="redup kecil">Disetujui, belum cair</div><div class="angka">{{ $statistik['disetujui'] }}</div></div>
        <div class="stat hijau"><div class="redup kecil">Dana tersalurkan</div><div class="angka">{{ rupiah($statistik['dicairkan']) }}</div></div>
    </div>
    <br>

    <div class="grid grid-2">
        <div class="kartu">
            <h2>Serapan Anggaran Organisasi</h2>
            @forelse ($organisasi as $org)
                @php($cair = (int) ($terserap[$org->id] ?? 0))
                @php($pagu = $org->saldo_anggaran + $cair)
                <div class="serapan">
                    <div class="serapan-kepala">
                        <span class="tebal">{{ $org->nama }}</span>
                        <span class="redup">{{ rupiah($cair) }} / {{ rupiah($pagu) }}</span>
                    </div>
                    <meter min="0" max="{{ max($pagu, 1) }}" value="{{ $cair }}" low="{{ $pagu * 0.5 }}" high="{{ $pagu * 0.85 }}" optimum="{{ $pagu * 0.3 }}"></meter>
                    <div class="kecil redup">Sisa pagu: {{ rupiah($org->saldo_anggaran) }}</div>
                </div>
            @empty
                <div class="kosong">Belum ada data organisasi.</div>
            @endforelse
        </div>

        <div class="kartu">
            <h2>Pengumuman Terbaru</h2>
            @forelse ($pengumuman as $p)
                <div class="serapan">
                    <div class="tebal">{{ $p->judul }}</div>
                    <div class="kecil redup">{{ $p->created_at->translatedFormat('d M Y') }}</div>
                    <div class="kecil">{{ \Illuminate\Support\Str::limit($p->isi, 140) }}</div>
                </div>
            @empty
                <div class="kosong">Belum ada pengumuman.</div>
            @endforelse
            <a href="{{ route('pengumuman.index') }}" class="kecil">Lihat semua →</a>
        </div>
    </div>

    <div class="kartu">
        <div class="topbar">
            <h2>Pengajuan Terbaru</h2>
            @can('create', App\Models\Proposal::class)
                <a href="{{ route('proposals.create') }}" class="tombol">+ Ajukan Proposal</a>
            @endcan
        </div>
        @include('proposals._tabel', ['proposals' => $terbaru])
    </div>
@endsection
