<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TarikDanaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            // [KEAMANAN – P11] 'integer' + 'min' menolak nilai negatif,
            // pecahan, notasi ilmiah (1e9), dan string non-angka.
            'jumlah' => ['required', 'integer', 'min:'.config('sidana.tarik_min'), 'max:'.config('sidana.tarik_maks')],
            'pin' => ['required', 'digits:6'],
        ];
    }
}
