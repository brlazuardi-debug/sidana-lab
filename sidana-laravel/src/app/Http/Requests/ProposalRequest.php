<?php

namespace App\Http\Requests;

use App\Models\Proposal;
use Illuminate\Foundation\Http\FormRequest;

class ProposalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Proposal::class);
    }

    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:150'],
            'deskripsi' => ['required', 'string', 'max:5000'],
            'tanggal_kegiatan' => ['required', 'date', 'after:today'],
            // [KEAMANAN – P11] Nominal: integer, minimal 1 (tidak 0/negatif),
            // dengan batas atas yang masuk akal.
            'anggaran_diminta' => ['required', 'integer', 'min:100000', 'max:100000000'],
        ];
    }
}
