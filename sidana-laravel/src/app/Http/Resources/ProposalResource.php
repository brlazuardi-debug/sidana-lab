<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProposalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'judul' => $this->judul,
            'deskripsi' => $this->deskripsi,
            'tanggal_kegiatan' => $this->tanggal_kegiatan?->toDateString(),
            'anggaran_diminta' => $this->anggaran_diminta,
            'status' => $this->status,
            'organisasi' => $this->organisasi?->singkatan,
            // Hanya nama pengaju, bukan seluruh objek User.
            'pengaju' => $this->user?->name,
            'catatan_verifikator' => $this->catatan_verifikator,
            'diajukan_pada' => $this->created_at?->toIso8601String(),
            'lampiran' => $this->whenLoaded('lampiran', fn () => $this->lampiran->map(fn ($l) => [
                'id' => $l->id, 'nama' => $l->original_name, 'mime' => $l->mime, 'ukuran' => $l->size,
            ])),
        ];
    }
}
