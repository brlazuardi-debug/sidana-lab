<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MutasiDompet extends Model
{
    protected $table = 'mutasi_dompet';

    protected $fillable = ['dompet_id', 'jenis', 'jumlah', 'saldo_akhir', 'keterangan'];
}
