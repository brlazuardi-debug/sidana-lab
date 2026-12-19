<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KlaimInsentif extends Model
{
    protected $table = 'klaim_insentif';

    protected $fillable = ['nama_lomba', 'peringkat'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
