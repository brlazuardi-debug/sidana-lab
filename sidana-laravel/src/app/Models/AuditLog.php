<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    protected $fillable = ['user_id', 'aksi', 'detail', 'ip'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * [KEAMANAN – Logging & Monitoring]
     * Catat aksi penting (login gagal, persetujuan, pencairan, upload, penolakan
     * SSRF, akses ditolak) agar insiden bisa ditelusuri. JANGAN mencatat
     * password, PIN, atau token.
     */
    public static function catat(string $aksi, ?string $detail = null, ?int $userId = null): void
    {
        static::create([
            'user_id' => $userId ?? auth()->id(),
            'aksi' => $aksi,
            'detail' => $detail ? mb_substr($detail, 0, 1000) : null,
            'ip' => request()?->ip(),
        ]);
    }
}
