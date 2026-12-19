@extends('layouts.app')
@section('judul', 'Manajemen Pengguna')
@section('subjudul', 'Peran, organisasi, dan status akun')
@section('konten')
    <div class="kartu">
        <div class="tabel-wrap">
        <table>
            <thead><tr><th>Pengguna</th><th>Peran</th><th>Organisasi</th><th>Aktif</th><th></th></tr></thead>
            <tbody>
            @foreach ($users as $user)
                <tr>
                    <td>
                        <div class="tebal">{{ $user->name }}</div>
                        <div class="kecil redup">{{ $user->email }} · {{ $user->nim ?? '—' }}</div>
                    </td>
                    <td colspan="4">
                        <form method="POST" action="{{ route('admin.users.update', $user) }}" class="baris-form">
                            @csrf @method('PATCH')
                            <select name="role" aria-label="Peran">
                                @foreach ($roles as $r)<option value="{{ $r }}" @selected($user->role === $r)>{{ $r }}</option>@endforeach
                            </select>
                            <select name="organisasi_id" aria-label="Organisasi">
                                <option value="">— tanpa organisasi —</option>
                                @foreach ($organisasi as $o)<option value="{{ $o->id }}" @selected($user->organisasi_id === $o->id)>{{ $o->singkatan }}</option>@endforeach
                            </select>
                            <select name="is_active" aria-label="Status">
                                <option value="1" @selected($user->is_active)>Aktif</option>
                                <option value="0" @selected(! $user->is_active)>Nonaktif</option>
                            </select>
                            <div class="tetap"><button type="submit" class="tombol tombol-kecil" @disabled($user->is(auth()->user()))>Simpan</button></div>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        </div>
        <div class="paginasi">{{ $users->links() }}</div>
    </div>
@endsection
