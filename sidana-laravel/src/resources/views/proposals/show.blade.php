@extends('layouts.app')
@section('judul', 'Proposal #'.$proposal->id)
@section('subjudul', $proposal->organisasi->nama)
@section('konten')
    <div class="grid grid-2">
        <div class="kartu">
            <div class="topbar">
                <h2>{{ $proposal->judul }}</h2>
                @include('partials.status')
            </div>
            <table>
                <tr><th>Pengaju</th><td>{{ $proposal->user->name }}</td></tr>
                <tr><th>Organisasi</th><td>{{ $proposal->organisasi->nama }}</td></tr>
                <tr><th>Tanggal kegiatan</th><td>{{ $proposal->tanggal_kegiatan->translatedFormat('d F Y') }}</td></tr>
                <tr><th>Anggaran</th><td class="tebal">{{ rupiah($proposal->anggaran_diminta) }}</td></tr>
            </table>
            <h3>Deskripsi</h3>
            {{-- e() meng-escape HTML dulu, BARU nl2br() menambah <br>. Urutan ini
                 penting: nl2br(e($x)) aman DAN baris baru tampil benar.
                 e(nl2br($x)) aman tetapi <br /> tampil sebagai teks.
                 {!! nl2br($x) !!} tanpa e() TIDAK aman (XSS). --}}
            <p>{!! nl2br(e($proposal->deskripsi)) !!}</p>
        </div>

        <div class="kartu">
            <h2>Riwayat Status</h2>
            <ul class="timeline">
                <li class="selesai">
                    <div class="tebal">Diajukan</div>
                    <div class="kecil redup">{{ $proposal->created_at->translatedFormat('d M Y H:i') }} · {{ $proposal->user->name }}</div>
                </li>
                <li @class(['selesai' => in_array($proposal->status, ['disetujui', 'dicairkan']), 'gagal' => $proposal->status === 'ditolak'])>
                    <div class="tebal">{{ $proposal->status === 'ditolak' ? 'Ditolak' : 'Verifikasi Kemahasiswaan' }}</div>
                    @if ($proposal->verified_at)
                        <div class="kecil redup">{{ $proposal->verified_at->translatedFormat('d M Y H:i') }} · {{ $proposal->verifikator?->name }}</div>
                        @if ($proposal->catatan_verifikator)
                            <div class="kecil">“{{ $proposal->catatan_verifikator }}”</div>
                        @endif
                    @else
                        <div class="kecil redup">Menunggu</div>
                    @endif
                </li>
                @if ($proposal->status !== 'ditolak')
                    <li @class(['selesai' => $proposal->status === 'dicairkan'])>
                        <div class="tebal">Pencairan Dana</div>
                        @if ($proposal->disbursed_at)
                            <div class="kecil redup">{{ $proposal->disbursed_at->translatedFormat('d M Y H:i') }} · {{ $proposal->pencair?->name }}</div>
                        @else
                            <div class="kecil redup">Menunggu</div>
                        @endif
                    </li>
                @endif
            </ul>

            @can('verifikasi', $proposal)
                <a href="{{ route('verifikasi.index') }}" class="tombol">Proses di Antrean Verifikasi</a>
            @endcan
            @can('cairkan', $proposal)
                <form method="POST" action="{{ route('pencairan.cairkan', $proposal) }}" class="inline" data-konfirmasi="Cairkan dana proposal ini?">
                    @csrf
                    <button type="submit" class="tombol tombol-hijau">Cairkan Dana</button>
                </form>
            @endcan
        </div>
    </div>

    <div class="kartu">
        <h2>Lampiran &amp; Bukti Kegiatan</h2>
        <div class="tabel-wrap">
        <table>
            <thead><tr><th>Nama berkas</th><th>Tipe</th><th>Ukuran</th><th>Sumber</th><th>Diunggah</th><th></th></tr></thead>
            <tbody>
            @forelse ($proposal->lampiran as $l)
                <tr>
                    <td>{{ $l->original_name }}</td>
                    <td><span class="badge badge-netral">{{ $l->mime }}</span></td>
                    <td>{{ number_format($l->size / 1024, 1, ',', '.') }} KB</td>
                    <td>{{ $l->sumber === 'url' ? 'Import URL' : 'Unggah' }}</td>
                    <td class="kecil">{{ $l->created_at->translatedFormat('d M Y H:i') }}</td>
                    <td><a href="{{ route('lampiran.unduh', $l) }}" class="tombol tombol-garis tombol-kecil">Unduh</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="kosong">Belum ada lampiran.</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>

        @can('lampirkan', $proposal)
            <br>
            <div class="grid grid-2">
                <form method="POST" action="{{ route('lampiran.upload', $proposal) }}" enctype="multipart/form-data">
                    @csrf
                    <h3>Unggah berkas</h3>
                    <div class="field">
                        <input type="file" name="berkas" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required>
                        <div class="bantuan">PDF/JPG/PNG, maks. 5 MB. Atribut <code>accept</code> hanya memudahkan pengguna; pemeriksaan sebenarnya di server.</div>
                    </div>
                    <button type="submit" class="tombol">Unggah</button>
                </form>
                <form method="POST" action="{{ route('lampiran.import', $proposal) }}">
                    @csrf
                    <h3>Impor dari URL</h3>
                    <div class="field">
                        <input type="url" name="url" value="{{ old('url') }}" placeholder="https://…" required>
                        <div class="bantuan">Hanya dari domain tepercaya: {{ implode(', ', config('sidana.import_url.allowed_hosts')) }}</div>
                    </div>
                    <button type="submit" class="tombol tombol-garis">Impor</button>
                </form>
            </div>
        @endcan
    </div>
@endsection
