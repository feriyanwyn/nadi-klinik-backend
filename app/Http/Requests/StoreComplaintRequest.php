<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreComplaintRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'complaint_text' => ['required', 'string', 'max:2000'],
            'diagnosis' => ['nullable', 'string', 'max:1000'],
            'tensi' => ['nullable', 'string', 'max:30'],
            'suhu' => ['nullable', 'string', 'max:20'],
            'bb' => ['nullable', 'string', 'max:20'],
            'jenis_kulit' => ['nullable', 'string', 'max:50'],
            'next_action' => ['nullable', 'in:tindakan,rujukan'],
        ];
    }

    public function messages(): array
    {
        return [
            'complaint_text.required' => 'Catatan keluhan atau perawatan wajib diisi.',
        ];
    }
}
