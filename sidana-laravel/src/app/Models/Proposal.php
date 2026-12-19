<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Proposal extends Model
{
    use HasFactory;

    public const DIAJUKAN = 'diajukan';
    public const DISETUJUI = 'disetujui';
    public const DITOLAK = 'ditolak';
    public const DICAIRKAN = 'dicairkan';

    /**
     * [KEAMANAN – P9/P11] Hanya data isian mahasiswa yang fillable.
     * 'status', 'user_id', 'organisasi_id', 'verified_by', 'disbursed_by'
     * diisi oleh server, sehingga mahasiswa tidak bisa mengirim status=dicairkan
     * dari formulir (workflow bypass).
     */
    protected $fillable = ['judul', 'deskripsi', 'tanggal_kegiatan', 'anggaran_diminta'];

    protected function casts(): array
    {
        return [
            'tanggal_kegiatan' => 'date',
            'anggaran_diminta' => 'integer',
            'verified_at' => 'datetime',
            'disbursed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function organisasi(): BelongsTo
    {
        return $this->belongsTo(Organisasi::class);
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function pencair(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disbursed_by');
    }

    public function lampiran(): HasMany
    {
        return $this->hasMany(Lampiran::class);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::DIAJUKAN => 'Menunggu Verifikasi',
            self::DISETUJUI => 'Disetujui',
            self::DITOLAK => 'Ditolak',
            self::DICAIRKAN => 'Dana Dicairkan',
            default => $this->status,
        };
    }
}
