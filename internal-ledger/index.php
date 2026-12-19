<?php
// Layanan buku besar internal (simulasi). Tanpa autentikasi karena
// "dianggap aman" berada di jaringan internal: asumsi yang dipatahkan oleh SSRF.
header('Content-Type: application/json');
header('X-Service: internal-ledger');

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
error_log(sprintf('[ledger] %s %s dari %s', $_SERVER['REQUEST_METHOD'], $path, $_SERVER['REMOTE_ADDR']));

$data = match ($path) {
    '/' => [
        'layanan' => 'internal-ledger',
        'deskripsi' => 'Buku besar keuangan internal universitas (hanya jaringan internal).',
        'endpoint' => ['/api/rekening', '/admin/config'],
    ],
    '/api/rekening' => [
        'rekening' => [
            ['organisasi' => 'HIMA-IF', 'bank' => 'Bank Kampus', 'nomor' => '700-111-2223', 'saldo' => 25000000],
            ['organisasi' => 'UKM-ROBOT', 'bank' => 'Bank Kampus', 'nomor' => '700-111-4445', 'saldo' => 15000000],
        ],
    ],
    '/admin/config' => [
        'catatan' => 'DATA SIMULASI untuk praktikum - jika ini terbaca dari SiDana, perlindungan SSRF gagal.',
        'gateway_bank_api_key' => 'SIMULASI-ledger-key-0000',
        'db_dsn' => 'pgsql://ledger:simulasi@ledger-db/ledger',
    ],
    default => null,
};

if ($data === null) {
    http_response_code(404);
    $data = ['error' => 'tidak ditemukan'];
}

echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), "\n";
