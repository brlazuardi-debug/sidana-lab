<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_MAHASISWA = 'mahasiswa';
    public const ROLE_VERIFIKATOR = 'verifikator';
    public const ROLE_KEUANGAN = 'keuangan';
    public const ROLE_ADMIN = 'admin';

    public const ROLES = [
        self::ROLE_MAHASISWA, self::ROLE_VERIFIKATOR, self::ROLE_KEUANGAN, self::ROLE_ADMIN,
    ];

    /**
     * [KEAMANAN – P9 Mass Assignment]
     * $fillable adalah ALLOWLIST kolom yang boleh diisi lewat create()/fill()/update().
     * Kolom 'role', 'is_active', 'organisasi_id', dan 'pin' SENGAJA tidak dicantumkan.
     * Walaupun penyerang menambahkan field role=admin pada request, Eloquent akan
     * mengabaikannya. Kolom tersebut hanya diubah lewat assignment eksplisit
     * ($user->role = ...) di controller yang sudah diotorisasi (misal: Admin).
     *
     * Hindari: protected $guarded = [];  (artinya SEMUA kolom boleh diisi).
     */
    protected $fillable = [
        'name',
        'nim',
        'email',
        'password',
        'phone',
        'nik',
        'no_rekening',
    ];

    /**
     * [KEAMANAN – P12 Excessive Data Exposure]
     * Kolom yang tidak boleh ikut keluar saat model diubah ke JSON/array.
     * Ini lapisan pengaman kedua; lapisan utama adalah API Resource
     * (app/Http/Resources) yang memilih field secara eksplisit.
     */
    protected $hidden = [
        'password',
        'remember_token',
        'pin',
        'nik',
        'no_rekening',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            // [KEAMANAN] 'hashed' => otomatis bcrypt saat diisi.
            'password' => 'hashed',
            'pin' => 'hashed',
            'is_active' => 'boolean',
            // [KEAMANAN] Data pribadi dienkripsi dengan APP_KEY (AES-256-CBC + MAC).
            // Jika file database.sqlite bocor, NIK & rekening tetap tidak terbaca.
            'nik' => 'encrypted',
            'no_rekening' => 'encrypted',
        ];
    }

    public function organisasi(): BelongsTo
    {
        return $this->belongsTo(Organisasi::class);
    }

    public function proposals(): HasMany
    {
        return $this->hasMany(Proposal::class);
    }

    public function dompet(): HasOne
    {
        return $this->hasOne(DompetInsentif::class);
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /** Tampilkan nomor rekening dalam bentuk tersamar, misal ****6789. */
    public function rekeningTersamar(): ?string
    {
        if (! $this->no_rekening) {
            return null;
        }

        return str_repeat('*', max(0, strlen($this->no_rekening) - 4)).substr($this->no_rekening, -4);
    }
}
