<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * [KEAMANAN – P9/P12] Hanya data profil "milik pengguna" yang boleh diubah.
 * Dipakai bersama oleh halaman Profil (web) dan PATCH /api/v1/profil.
 */
class ProfileUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'regex:/^(\+62|0)[0-9]{8,13}$/'],
            'nik' => ['nullable', 'digits:16'],
            'no_rekening' => ['nullable', 'regex:/^[0-9]{8,20}$/'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nama', 'phone' => 'nomor HP', 'nik' => 'NIK', 'no_rekening' => 'nomor rekening'];
    }
}
