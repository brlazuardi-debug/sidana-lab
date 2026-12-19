<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MutasiAnggaran extends Model
{
    protected $table = 'mutasi_anggaran';

    protected $fillable = ['organisasi_id', 'proposal_id', 'jumlah', 'saldo_akhir', 'keterangan'];
}
