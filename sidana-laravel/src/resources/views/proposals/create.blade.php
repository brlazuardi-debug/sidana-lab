@extends('layouts.app')
@section('judul', 'Ajukan Proposal')
@section('subjudul', 'Pengajuan dana atas nama '.auth()->user()->organisasi->nama)
@section('konten')
    <div class="kartu">
        <form method="POST" action="{{ route('proposals.store') }}">
            @csrf
            <div class="field">
                <label for="judul">Judul kegiatan</label>
                <input id="judul" type="text" name="judul" value="{{ old('judul') }}" maxlength="150" required>
            </div>
            <div class="field">
                <label for="deskripsi">Deskripsi &amp; rincian anggaran</label>
                <textarea id="deskripsi" name="deskripsi" required maxlength="5000">{{ old('deskripsi') }}</textarea>
                <div class="bantuan">Uraikan tujuan kegiatan dan rincian biaya (konsumsi, sewa, transportasi, dll).</div>
            </div>
            <div class="baris-form">
                <div class="field">
                    <label for="tanggal_kegiatan">Tanggal kegiatan</label>
                    <input id="tanggal_kegiatan" type="date" name="tanggal_kegiatan" value="{{ old('tanggal_kegiatan') }}" required>
                </div>
                <div class="field">
                    <label for="anggaran_diminta">Anggaran diminta (Rp)</label>
                    <input id="anggaran_diminta" type="number" name="anggaran_diminta" value="{{ old('anggaran_diminta') }}" min="100000" step="1000" required>
                    <div class="bantuan">Rp 100.000 s.d. Rp 100.000.000. Batas ini juga dicek di server.</div>
                </div>
            </div>
            <button type="submit" class="tombol">Kirim Pengajuan</button>
            <a href="{{ route('proposals.index') }}" class="tombol tombol-garis">Batal</a>
        </form>
    </div>
@endsection
