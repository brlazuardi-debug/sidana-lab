@extends('layouts.app')
@section('judul', 'Profil & Keamanan Akun')
@section('konten')
    <div class="grid grid-2">
        <div class="kartu">
            <h2>Data Profil</h2>
            <table>
                <tr><th>Email</th><td>{{ $user->email }}</td></tr>
                <tr><th>NIM</th><td>{{ $user->nim ?? '—' }}</td></tr>
                <tr><th>Peran</th><td><span class="badge badge-ungu">{{ $user->role }}</span></td></tr>
                <tr><th>Organisasi</th><td>{{ $user->organisasi?->nama ?? 'Belum ditetapkan' }}</td></tr>
            </table>
            <p class="bantuan">Peran dan organisasi hanya dapat diubah oleh admin.</p>

            <form method="POST" action="{{ route('profil.update') }}">
                @csrf @method('PATCH')
                <div class="field">
                    <label for="name">Nama</label>
                    <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required>
                </div>
                <div class="field">
                    <label for="phone">Nomor HP</label>
                    <input id="phone" type="text" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="08xxxxxxxxxx">
                </div>
                <div class="field">
                    <label for="nik">NIK</label>
                    <input id="nik" type="text" name="nik" value="{{ old('nik', $user->nik) }}" inputmode="numeric" maxlength="16">
                    <div class="bantuan">Disimpan terenkripsi di database.</div>
                </div>
                <div class="field">
                    <label for="no_rekening">Nomor rekening</label>
                    <input id="no_rekening" type="text" name="no_rekening" value="{{ old('no_rekening', $user->no_rekening) }}" inputmode="numeric">
                </div>
                <button type="submit" class="tombol">Simpan Profil</button>
            </form>
        </div>

        <div>
            <div class="kartu">
                <h2>Ganti Password</h2>
                <form method="POST" action="{{ route('profil.password') }}">
                    @csrf @method('PUT')
                    <div class="field"><label for="pl1">Password lama</label><input id="pl1" type="password" name="password_lama" required autocomplete="current-password"></div>
                    <div class="field"><label for="pb">Password baru</label><input id="pb" type="password" name="password" required autocomplete="new-password"></div>
                    <div class="field"><label for="pbk">Ulangi password baru</label><input id="pbk" type="password" name="password_confirmation" required></div>
                    <button type="submit" class="tombol">Ganti Password</button>
                </form>
            </div>

            <div class="kartu">
                <h2>PIN Transaksi</h2>
                <p class="kecil redup">Status: {!! $user->pin ? '<span class="badge badge-dicairkan">Sudah diatur</span>' : '<span class="badge badge-diajukan">Belum diatur</span>' !!}</p>
                <form method="POST" action="{{ route('profil.pin') }}">
                    @csrf @method('PUT')
                    <div class="field"><label for="pl2">Password akun</label><input id="pl2" type="password" name="password_lama" required></div>
                    <div class="baris-form">
                        <div class="field"><label for="pin">PIN baru (6 digit)</label><input id="pin" type="password" name="pin" inputmode="numeric" maxlength="6" required autocomplete="off"></div>
                        <div class="field"><label for="pink">Ulangi PIN</label><input id="pink" type="password" name="pin_confirmation" inputmode="numeric" maxlength="6" required autocomplete="off"></div>
                    </div>
                    <button type="submit" class="tombol">Simpan PIN</button>
                </form>
            </div>
        </div>
    </div>
@endsection
