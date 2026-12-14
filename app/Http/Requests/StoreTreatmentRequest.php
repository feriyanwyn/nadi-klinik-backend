<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTreatmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'action_name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'fee' => ['required', 'numeric', 'min:0'],
            'final_notes' => ['nullable', 'string', 'max:2000'],
            'prescription_notes' => ['nullable', 'string', 'max:1000'],
            'medicines' => ['nullable', 'array'],
            'medicines.*.medicine_id' => ['required_with:medicines.*.quantity', 'nullable', 'exists:medicines,id'],
            'medicines.*.quantity' => ['required_with:medicines.*.medicine_id', 'nullable', 'integer', 'min:1'],
            'medicines.*.dosage' => ['nullable', 'string', 'max:120'],
        ];
    }

    public function messages(): array
    {
        return [
            'action_name.required' => 'Nama tindakan wajib diisi.',
            'fee.required' => 'Biaya tindakan wajib diisi.',
            'fee.min' => 'Biaya tindakan tidak boleh negatif.',
        ];
    }
}
