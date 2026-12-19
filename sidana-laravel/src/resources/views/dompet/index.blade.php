@extends('layouts.app')
@section('judul', 'Dompet Insentif')
@section('subjudul', 'Insentif prestasi lomba mahasiswa')
@section('konten')
    <div class="grid grid-4">
        <div class="stat hijau"><div class="redup kecil">Saldo dompet</div><div class="angka">{{ rupiah($dompet->saldo) }}</div></div>
        <div class="stat"><div class="redup kecil">Semester aktif</div><div class="angka">{{ config('sidana.semester_aktif') }}</div></div>
        <div class="stat ungu"><div class="redup kecil">Rekening tujuan</div><div class="angka">{{ auth()->user()->rekeningTersamar() ?? '—' }}</div></div>
    </div>
    <br>

    <div class="grid grid-2">
        <div class="kartu">
            <h2>Klaim Insentif Lomba</h2>
            @if ($sudahKlaim)
                <div class="alert alert-info">Anda sudah mengklaim insentif untuk semester {{ config('sidana.semester_aktif') }}.</div>
            @endif
            <form method="POST" action="{{ route('dompet.klaim') }}">
                @csrf
                <div class="field">
                    <label for="nama_lomba">Nama lomba</label>
                    <input id="nama_lomba" type="text" name="nama_lomba" value="{{ old('nama_lomba') }}" required maxlength="150">
                </div>
                <div class="field">
                    <label for="peringkat">Peringkat</label>
                    <select id="peringkat" name="peringkat" required>
                        @foreach ($tabelInsentif as $kode => $nominal)
                            <option value="{{ $kode }}">{{ ucfirst(str_replace('-', ' ', $kode)) }} — {{ rupiah($nominal) }}</option>
                        @endforeach
                    </select>
                    <div class="bantuan">Nominal ditentukan oleh server berdasarkan peringkat. Maksimal 1 klaim per semester.</div>
                </div>
                {{-- Tombol dinonaktifkan hanya untuk kenyamanan; aturan sebenarnya
                     ditegakkan UNIQUE constraint di database. --}}
                <button type="submit" class="tombol" @disabled($sudahKlaim)>Klaim</button>
            </form>
        </div>

        <div class="kartu">
            <h2>Tarik Dana ke Rekening</h2>
            <form method="POST" action="{{ route('dompet.tarik') }}" data-konfirmasi="Proses penarikan dana?">
                @csrf
                <div class="field">
                    <label for="jumlah">Jumlah (Rp)</label>
                    <input id="jumlah" type="number" name="jumlah" min="{{ config('sidana.tarik_min') }}" max="{{ config('sidana.tarik_maks') }}" step="1000" required>
                    <div class="bantuan">Min {{ rupiah(config('sidana.tarik_min')) }}, maks {{ rupiah(config('sidana.tarik_maks')) }} per transaksi.</div>
                </div>
                <div class="field">
                    <label for="pin">PIN transaksi (6 digit)</label>
                    <input id="pin" type="password" name="pin" inputmode="numeric" maxlength="6" required autocomplete="off">
                    <div class="bantuan">Dibatasi 5 percobaan per menit. Belum punya PIN? Atur di <a href="{{ route('profil.edit') }}">Profil</a>.</div>
                </div>
                <button type="submit" class="tombol tombol-hijau">Tarik Dana</button>
            </form>
        </div>
    </div>

    <div class="kartu">
        <h2>Mutasi Dompet</h2>
        <div class="tabel-wrap">
        <table>
            <thead><tr><th>Waktu</th><th>Keterangan</th><th class="kanan">Jumlah</th><th class="kanan">Saldo</th></tr></thead>
            <tbody>
            @forelse ($mutasi as $m)
                <tr>
                    <td class="kecil">{{ $m->created_at->translatedFormat('d M Y H:i:s') }}</td>
                    <td>{{ $m->keterangan }}</td>
                    <td class="kanan">
                        <span @class(['badge', 'badge-dicairkan' => $m->jenis === 'masuk', 'badge-ditolak' => $m->jenis === 'keluar'])>
                            {{ $m->jenis === 'masuk' ? '+' : '−' }} {{ rupiah($m->jumlah) }}
                        </span>
                    </td>
                    <td class="kanan">{{ rupiah($m->saldo_akhir) }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="kosong">Belum ada mutasi.</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
    </div>

    <div class="kartu">
        <h2>Riwayat Klaim</h2>
        <table>
            <thead><tr><th>Semester</th><th>Lomba</th><th>Peringkat</th><th class="kanan">Insentif</th></tr></thead>
            <tbody>
            @forelse ($klaim as $k)
                <tr><td>{{ $k->semester }}</td><td>{{ $k->nama_lomba }}</td><td>{{ $k->peringkat }}</td><td class="kanan">{{ rupiah($k->jumlah) }}</td></tr>
            @empty
                <tr><td colspan="4" class="kosong">Belum ada klaim.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
