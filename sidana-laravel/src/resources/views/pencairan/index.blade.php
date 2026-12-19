@extends('layouts.app')
@section('judul', 'Pencairan Dana')
@section('subjudul', 'Proposal disetujui yang siap dicairkan')
@section('konten')
    <div class="kartu">
        <h2>Siap Dicairkan</h2>
        <div class="tabel-wrap">
        <table>
            <thead><tr><th>#</th><th>Kegiatan</th><th>Organisasi</th><th>Sisa Pagu</th><th class="kanan">Diminta</th><th>Disetujui oleh</th><th></th></tr></thead>
            <tbody>
            @forelse ($siap as $p)
                <tr>
                    <td>{{ $p->id }}</td>
                    <td><a href="{{ route('proposals.show', $p) }}">{{ $p->judul }}</a></td>
                    <td>{{ $p->organisasi->singkatan }}</td>
                    <td>{{ rupiah($p->organisasi->saldo_anggaran) }}</td>
                    <td class="kanan tebal">{{ rupiah($p->anggaran_diminta) }}</td>
                    <td class="kecil">{{ $p->verifikator?->name }}<br><span class="redup">{{ $p->verified_at?->translatedFormat('d M Y H:i') }}</span></td>
                    <td>
                        <form method="POST" action="{{ route('pencairan.cairkan', $p) }}" data-konfirmasi="Cairkan {{ rupiah($p->anggaran_diminta) }} untuk proposal #{{ $p->id }}?">
                            @csrf
                            <button type="submit" class="tombol tombol-hijau tombol-kecil">Cairkan</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="kosong">Tidak ada proposal yang menunggu pencairan.</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
    </div>

    <div class="kartu">
        <h2>Riwayat Mutasi Anggaran</h2>
        <div class="tabel-wrap">
        <table>
            <thead><tr><th>Waktu</th><th>Keterangan</th><th class="kanan">Jumlah</th><th class="kanan">Sisa Pagu</th></tr></thead>
            <tbody>
            @forelse ($riwayat as $m)
                <tr>
                    <td class="kecil">{{ $m->created_at->translatedFormat('d M Y H:i') }}</td>
                    <td>{{ $m->keterangan }}</td>
                    <td class="kanan">− {{ rupiah($m->jumlah) }}</td>
                    <td class="kanan">{{ rupiah($m->saldo_akhir) }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="kosong">Belum ada pencairan.</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
    </div>
@endsection
