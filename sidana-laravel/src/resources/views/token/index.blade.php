@extends('layouts.app')
@section('judul', 'Token API')
@section('subjudul', 'Akses REST API /api/v1 dengan Laravel Sanctum')
@section('konten')
    @if ($tokenBaru)
        <div class="kartu">
            <h2>Token baru Anda</h2>
            <div class="alert alert-kuning">Salin sekarang. Token ini <strong>hanya ditampilkan sekali</strong>; database hanya menyimpan hash-nya.</div>
            <div class="kotak-token mono" id="token-baru">{{ $tokenBaru }}</div>
            <br><button type="button" class="tombol tombol-garis tombol-kecil" data-salin="token-baru">Salin token</button>
        </div>
    @endif

    <div class="grid grid-2">
        <div class="kartu">
            <h2>Buat Token</h2>
            <form method="POST" action="{{ route('token.store') }}">
                @csrf
                <div class="field">
                    <label for="nama">Nama token</label>
                    <input id="nama" type="text" name="nama" placeholder="mis. laptop-praktikum" required maxlength="50">
                </div>
                <label>Kemampuan (abilities)</label>
                @foreach ($abilities as $kode => $ket)
                    <label class="cek"><input type="checkbox" name="abilities[]" value="{{ $kode }}" @checked(str_ends_with($kode, ':read'))>
                        <span><code>{{ $kode }}</code> <span class="redup kecil">— {{ $ket }}</span></span></label>
                @endforeach
                <div class="bantuan">Pilih seperlunya (least privilege). Token berlaku {{ intdiv(config('sidana.token_expiry_minutes'), 1440) }} hari.</div>
                <br><button type="submit" class="tombol">Buat Token</button>
            </form>
        </div>

        <div class="kartu">
            <h2>Contoh Pemakaian</h2>
            <pre class="mono kotak-token">curl -H "Accept: application/json" \
     -H "Authorization: Bearer &lt;TOKEN&gt;" \
     {{ url('/api/v1/pengajuan') }}</pre>
            <table class="kecil">
                <tr><td><code>POST /api/v1/login</code></td><td>token baca-saja, 2 jam</td></tr>
                <tr><td><code>GET /api/v1/pengajuan</code></td><td>pengajuan:read</td></tr>
                <tr><td><code>GET /api/v1/pengajuan/{id}</code></td><td>pengajuan:read + Policy</td></tr>
                <tr><td><code>GET|PATCH /api/v1/profil</code></td><td>profil:read / profil:update</td></tr>
                <tr><td><code>GET /api/v1/dompet</code></td><td>dompet:read</td></tr>
                <tr><td><code>POST /api/v1/dompet/tarik</code></td><td>dompet:withdraw + PIN</td></tr>
                <tr><td><code>GET /api/v1/admin/pengguna</code></td><td>admin:users + peran admin</td></tr>
                <tr><td><code>POST /api/v1/logout</code></td><td>mencabut token aktif</td></tr>
            </table>
        </div>
    </div>

    <div class="kartu">
        <h2>Token Aktif</h2>
        <div class="tabel-wrap">
        <table>
            <thead><tr><th>Nama</th><th>Kemampuan</th><th>Terakhir dipakai</th><th>Kedaluwarsa</th><th></th></tr></thead>
            <tbody>
            @forelse ($tokens as $t)
                <tr>
                    <td>{{ $t->name }}</td>
                    <td>@foreach ($t->abilities as $a)<span class="badge badge-netral">{{ $a }}</span> @endforeach</td>
                    <td class="kecil">{{ $t->last_used_at?->diffForHumans() ?? 'belum pernah' }}</td>
                    <td class="kecil">{{ $t->expires_at?->translatedFormat('d M Y H:i') ?? '—' }}</td>
                    <td>
                        <form method="POST" action="{{ route('token.destroy', $t->id) }}" data-konfirmasi="Cabut token ini?">
                            @csrf @method('DELETE')
                            <button type="submit" class="tombol tombol-merah tombol-kecil">Cabut</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="kosong">Belum ada token.</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
    </div>
@endsection
