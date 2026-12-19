<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DompetInsentif extends Model
{
    protected $table = 'dompet_insentif';

    // [KEAMANAN] 'saldo' sengaja tidak fillable. Perubahan saldo hanya melalui
    // App\Services\DompetService yang memakai UPDATE atomik.
    protected $fillable = [];

    protected function casts(): array
    {
        return ['saldo' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function mutasi(): HasMany
    {
        return $this->hasMany(MutasiDompet::class, 'dompet_id');
    }
}
