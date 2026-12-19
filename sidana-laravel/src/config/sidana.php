<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi khusus SiDana-Kampus
|--------------------------------------------------------------------------
| [KEAMANAN] Nilai yang menyangkut kebijakan keamanan dikumpulkan di satu
| tempat dan dibaca dari environment, BUKAN di-hardcode di controller.
*/

return [

    // Semester berjalan, dipakai untuk aturan "klaim insentif 1x per semester".
    'semester_aktif' => env('SIDANA_SEMESTER', '2026-Ganjil'),

    // [KEAMANAN – P11] Nominal insentif DITENTUKAN SERVER berdasarkan peringkat.
    // Klien hanya memilih peringkat; nominal dari klien tidak pernah dipercaya.
    'insentif' => [
        'juara-1' => 1_000_000,
        'juara-2' => 750_000,
        'juara-3' => 500_000,
        'finalis' => 250_000,
    ],

    // Batas penarikan dana dompet insentif per transaksi (rupiah).
    'tarik_min' => 10_000,
    'tarik_maks' => 5_000_000,

    // Simulasi latensi gateway bank (ms) saat penarikan. Dipakai untuk
    // menunjukkan bahwa walaupun ada jeda, race condition tetap tertutup
    // karena pengurangan saldo dilakukan secara atomik.
    'latensi_bank_ms' => (int) env('SIDANA_LATENSI_BANK_MS', 300),

    'upload' => [
        // [KEAMANAN – P10] Allowlist tipe berkas. SVG/HTML TIDAK diizinkan
        // karena dapat memuat JavaScript (stored XSS).
        'mimes' => ['application/pdf', 'image/jpeg', 'image/png'],
        'extensions' => ['pdf', 'jpg', 'jpeg', 'png'],
        'max_kb' => 5120,
    ],

    'import_url' => [
        // [KEAMANAN – P10 SSRF] Hanya skema & host di allowlist yang boleh diambil.
        'allowed_schemes' => ['https'],
        'allowed_ports' => [443],
        'allowed_hosts' => array_filter(array_map('trim', explode(',',
            env('SIDANA_IMPORT_ALLOWED_HOSTS', 'raw.githubusercontent.com')))),
        'timeout' => 5,
        'max_bytes' => 5 * 1024 * 1024,
    ],

    // Masa berlaku token API (menit) yang dibuat dari halaman Token API.
    'token_expiry_minutes' => (int) env('SIDANA_TOKEN_EXPIRY', 60 * 24 * 7),

    // Kemampuan (abilities) token yang tersedia per peran: prinsip least privilege.
    'token_abilities' => [
        'pengajuan:read' => 'Membaca pengajuan milik organisasi saya',
        'profil:read' => 'Membaca profil saya',
        'profil:update' => 'Mengubah profil saya',
        'dompet:read' => 'Melihat saldo dompet insentif',
        'dompet:withdraw' => 'Menarik dana dompet insentif (wajib PIN)',
        'admin:users' => 'Melihat daftar pengguna (khusus admin)',
    ],
];
