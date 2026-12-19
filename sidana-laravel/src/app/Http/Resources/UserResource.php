<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * [KEAMANAN – P12 Excessive Data Exposure / BOPLA]
 * API Resource adalah ALLOWLIST field yang dikirim ke klien. Jangan pernah
 * mengembalikan model mentah (return $user;) karena kolom baru yang sensitif
 * akan otomatis ikut terkirim tanpa disadari.
 */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $diriSendiri = $request->user()?->id === $this->id;

        return [
            'id' => $this->id,
            'nama' => $this->name,
            'nim' => $this->nim,
            'peran' => $this->role,
            'organisasi' => $this->organisasi?->singkatan,
            // Data pribadi hanya untuk pemiliknya, dan tetap disamarkan.
            'email' => $this->when($diriSendiri, $this->email),
            'rekening' => $this->when($diriSendiri, fn () => $this->rekeningTersamar()),
        ];
    }
}
