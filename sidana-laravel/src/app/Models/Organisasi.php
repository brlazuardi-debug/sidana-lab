<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Organisasi extends Model
{
    protected $table = 'organisasi';

    // [KEAMANAN] saldo_anggaran tidak fillable: saldo hanya berubah lewat
    // layanan pencairan (App\Services\PencairanService) dengan update atomik.
    protected $fillable = ['nama', 'singkatan'];

    protected function casts(): array
    {
        return ['saldo_anggaran' => 'integer'];
    }

    public function proposals(): HasMany
    {
        return $this->hasMany(Proposal::class);
    }

    public function anggota(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
