<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Dilempar ketika aturan bisnis menolak sebuah transaksi (saldo kurang,
 * status tidak valid, dsb). Pesannya aman ditampilkan ke pengguna karena
 * tidak memuat detail internal.
 */
class TransaksiDitolak extends RuntimeException
{
}
