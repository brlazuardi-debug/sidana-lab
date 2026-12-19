<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lampiran extends Model
{
    protected $table = 'lampiran';

    protected $fillable = ['original_name', 'stored_path', 'mime', 'size', 'sumber', 'sumber_url'];

    // [KEAMANAN] Lokasi fisik berkas tidak pernah dikirim ke klien.
    protected $hidden = ['stored_path'];

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(Proposal::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
