<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proposals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('organisasi_id')->constrained('organisasi')->cascadeOnDelete();
            $table->string('judul');
            $table->text('deskripsi');
            $table->date('tanggal_kegiatan');
            $table->unsignedBigInteger('anggaran_diminta');
            // Status: diajukan -> disetujui/ditolak -> dicairkan
            $table->string('status', 20)->default('diajukan')->index();
            $table->text('catatan_verifikator')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('disbursed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('disbursed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('lampiran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proposal_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // [KEAMANAN] Nama asli hanya untuk TAMPILAN. Berkas fisik disimpan
            // dengan nama acak (UUID) di 'stored_path' pada disk privat.
            $table->string('original_name');
            $table->string('stored_path');
            $table->string('mime', 100);
            $table->unsignedInteger('size');
            $table->string('sumber', 10)->default('upload'); // upload | url
            $table->string('sumber_url')->nullable();
            $table->timestamps();
        });

        Schema::create('pengumuman', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('judul');
            $table->text('isi');
            $table->timestamps();
        });

        Schema::create('dompet_insentif', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('saldo')->default(0);
            $table->timestamps();
        });

        Schema::create('mutasi_dompet', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dompet_id')->constrained('dompet_insentif')->cascadeOnDelete();
            $table->string('jenis', 10); // masuk | keluar
            $table->unsignedBigInteger('jumlah');
            $table->unsignedBigInteger('saldo_akhir');
            $table->string('keterangan');
            $table->timestamps();
        });

        Schema::create('klaim_insentif', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('semester', 10); // contoh: 2026-Ganjil
            $table->string('nama_lomba');
            $table->string('peringkat', 20);
            $table->unsignedBigInteger('jumlah');
            $table->timestamps();
            // [KEAMANAN] Aturan bisnis "klaim 1x per semester" ditegakkan oleh
            // DATABASE melalui UNIQUE constraint, bukan hanya oleh tombol yang
            // dinonaktifkan di tampilan. Dua request bersamaan pun tidak bisa
            // membuat dua baris klaim untuk semester yang sama.
            $table->unique(['user_id', 'semester']);
        });

        Schema::create('mutasi_anggaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organisasi_id')->constrained('organisasi')->cascadeOnDelete();
            $table->foreignId('proposal_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('jumlah');
            $table->unsignedBigInteger('saldo_akhir');
            $table->string('keterangan');
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('aksi', 60)->index();
            $table->text('detail')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'mutasi_anggaran', 'klaim_insentif', 'mutasi_dompet',
                  'dompet_insentif', 'pengumuman', 'lampiran', 'proposals'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
