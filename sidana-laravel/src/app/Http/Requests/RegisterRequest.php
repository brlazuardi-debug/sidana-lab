<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * [KEAMANAN – P9 Mass Assignment]
 * Form Request mendefinisikan field apa saja yang DITERIMA beserta aturannya.
 * Controller memakai $request->validated() sehingga hanya field di rules()
 * yang diteruskan ke model. Field tambahan (role, is_active, organisasi_id)
 * otomatis terbuang walaupun dikirim penyerang.
 */
class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'nim' => ['required', 'string', 'regex:/^[0-9]{8,15}$/', 'unique:users,nim'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nama', 'nim' => 'NIM'];
    }
}
