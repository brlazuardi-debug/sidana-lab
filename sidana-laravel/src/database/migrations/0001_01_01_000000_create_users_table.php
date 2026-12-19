<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Organisasi kemahasiswaan (HIMA, UKM, BEM) beserta pagu anggarannya.
        Schema::create('organisasi', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('singkatan', 20)->unique();
            // [KEAMANAN] Uang disimpan sebagai INTEGER (rupiah), bukan FLOAT.
            // Float menimbulkan galat pembulatan (0.1 + 0.2 != 0.3) yang bisa
            // dimanfaatkan atau menyebabkan selisih saldo.
            $table->unsignedBigInteger('saldo_anggaran')->default(0);
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('nim', 20)->nullable()->unique();
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            // [KEAMANAN] Kolom sensitif (role, is_active, organisasi_id) TIDAK
            // masuk $fillable pada model User, sehingga tidak bisa diisi lewat
            // input formulir. Lihat app/Models/User.php.
            $table->string('role', 20)->default('mahasiswa');
            $table->boolean('is_active')->default(true);
            $table->foreignId('organisasi_id')->nullable()->constrained('organisasi')->nullOnDelete();
            $table->string('phone', 20)->nullable();
            // [KEAMANAN] NIK dan nomor rekening disimpan TERENKRIPSI (cast
            // 'encrypted' di model). Kolom bertipe text karena ciphertext panjang.
            $table->text('nik')->nullable();
            $table->text('no_rekening')->nullable();
            // [KEAMANAN] PIN transaksi disimpan sebagai hash (bcrypt), sama
            // seperti password: server tidak pernah menyimpan PIN asli.
            $table->string('pin')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('organisasi');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
