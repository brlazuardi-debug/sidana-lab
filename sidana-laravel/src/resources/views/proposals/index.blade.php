@extends('layouts.app')
@section('judul', 'Proposal Kegiatan')
@section('subjudul', 'Cari dan pantau status pengajuan dana')
@section('konten')
    <div class="kartu">
        <form method="GET" action="{{ route('proposals.index') }}" class="baris-form">
            <div>
                <label for="q">Kata kunci</label>
                <input id="q" type="text" name="q" value="{{ $q }}" placeholder="Judul atau deskripsi…">
            </div>
            <div>
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">Semua</option>
                    @foreach (['diajukan' => 'Menunggu Verifikasi', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'dicairkan' => 'Dicairkan'] as $nilai => $teks)
                        <option value="{{ $nilai }}" @selected($status === $nilai)>{{ $teks }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="sort">Urutkan</label>
                <select id="sort" name="sort">
                    @foreach ($opsiUrut as $opsi)
                        <option value="{{ $opsi }}" @selected($sort === $opsi)>{{ ucfirst(str_replace('_', ' ', $opsi)) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="tetap"><button type="submit" class="tombol">Cari</button></div>
            @can('create', App\Models\Proposal::class)
                <div class="tetap"><a href="{{ route('proposals.create') }}" class="tombol tombol-hijau">+ Ajukan</a></div>
            @endcan
        </form>
    </div>

    <div class="kartu">
        @if ($q !== '')
            {{-- Input pencarian dipantulkan kembali dengan {{ }} => aman dari reflected XSS. --}}
            <p class="redup">Hasil pencarian untuk: <strong>{{ $q }}</strong> ({{ $proposals->total() }} data)</p>
        @endif
        @include('proposals._tabel')
        <div class="paginasi">{{ $proposals->links() }}</div>
    </div>
@endsection
