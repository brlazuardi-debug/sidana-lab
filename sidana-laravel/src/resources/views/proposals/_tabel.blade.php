<div class="tabel-wrap">
<table>
    <thead><tr><th>#</th><th>Judul Kegiatan</th><th>Organisasi</th><th>Tanggal</th><th class="kanan">Anggaran</th><th>Status</th></tr></thead>
    <tbody>
    @forelse ($proposals as $p)
        <tr>
            <td class="redup">{{ $p->id }}</td>
            <td><a href="{{ route('proposals.show', $p) }}">{{ $p->judul }}</a></td>
            <td>{{ $p->organisasi->singkatan }}</td>
            <td>{{ $p->tanggal_kegiatan->format('d/m/Y') }}</td>
            <td class="kanan">{{ rupiah($p->anggaran_diminta) }}</td>
            <td>@include('partials.status', ['proposal' => $p])</td>
        </tr>
    @empty
        <tr><td colspan="6" class="kosong">Tidak ada proposal.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
