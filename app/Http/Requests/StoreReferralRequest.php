<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreReferralRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'hospital_name' => ['required', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:255'],
            'reason' => ['required', 'string', 'max:2000'],
            'admin_fee' => ['nullable', 'numeric', 'min:0'],
            'letter_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'hospital_name.required' => 'Nama rumah sakit tujuan wajib diisi.',
            'reason.required' => 'Alasan rujukan wajib diisi.',
            'letter_file.required' => 'Surat rujukan dokter wajib dilampirkan.',
            'letter_file.mimes' => 'Format file harus PDF, JPG, atau PNG.',
            'letter_file.max' => 'Ukuran file maksimal 5 MB.',
        ];
    }
}
