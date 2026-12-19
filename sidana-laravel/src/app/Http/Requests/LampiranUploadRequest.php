<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * [KEAMANAN – P10] Validasi berlapis untuk unggahan:
 *  - extensions : ekstensi NAMA berkas (dari klien) harus di allowlist.
 *  - mimetypes  : tipe MIME yang DIDETEKSI SERVER dari isi berkas.
 *  - max        : batas ukuran (kilobyte).
 * LampiranService kembali memeriksa isi berkas (defense in depth).
 */
class LampiranUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('lampirkan', $this->route('proposal'));
    }

    public function rules(): array
    {
        return [
            'berkas' => [
                'required', 'file',
                'extensions:'.implode(',', config('sidana.upload.extensions')),
                'mimetypes:'.implode(',', config('sidana.upload.mimes')),
                'max:'.config('sidana.upload.max_kb'),
            ],
        ];
    }
}
