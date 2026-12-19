@extends('layouts.app')
@section('judul', 'Audit Log')
@section('subjudul', 'Jejak aktivitas penting untuk investigasi insiden')
@section('konten')
    <div class="kartu">
        <form method="GET" class="baris-form">
            <div>
                <label for="aksi">Filter awalan aksi</label>
                <input id="aksi" type="text" name="aksi" value="{{ $aksi }}" placeholder="mis. login, import_url, pin, akses">
            </div>
            <div class="tetap"><button type="submit" class="tombol">Filter</button></div>
        </form>
    </div>
    <div class="kartu">
        <div class="tabel-wrap">
        <table>
            <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Detail</th><th>IP</th></tr></thead>
            <tbody>
            @forelse ($logs as $log)
                <tr>
                    <td class="kecil">{{ $log->created_at->translatedFormat('d M Y H:i:s') }}</td>
                    <td>{{ $log->user?->name ?? 'tamu' }}</td>
                    @php($negatif = \Illuminate\Support\Str::contains($log->aksi, ['gagal', 'ditolak', 'salah']))
                    <td><span @class(['badge', 'badge-ditolak' => $negatif, 'badge-netral' => ! $negatif])>{{ $log->aksi }}</span></td>
                    {{-- Detail log bisa berisi input penyerang => tetap di-escape. --}}
                    <td class="kecil mono">{{ $log->detail }}</td>
                    <td class="kecil">{{ $log->ip }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="kosong">Belum ada log.</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
        <div class="paginasi">{{ $logs->links() }}</div>
    </div>
@endsection
