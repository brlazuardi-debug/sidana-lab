<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImportUrlRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('lampirkan', $this->route('proposal'));
    }

    public function rules(): array
    {
        // Validasi format di sini; validasi TUJUAN (SSRF) di SafeUrlFetcher.
        return ['url' => ['required', 'string', 'max:500', 'url:https']];
    }

    public function messages(): array
    {
        return ['url.url' => 'URL harus valid dan diawali https:// (skema lain seperti http:// atau file:// ditolak).'];
    }
}
