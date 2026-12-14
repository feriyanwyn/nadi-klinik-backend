<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMedicinePurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'buyer_name' => ['required', 'string', 'max:255'],
            'buyer_phone' => ['required', 'string', 'max:25'],
            'buyer_id_number' => ['required', 'string', 'max:30'],
            'buyer_address' => ['nullable', 'string', 'max:500'],
            'method' => ['required', 'in:cash,transfer,qris'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.medicine_id' => ['required', 'exists:medicines,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'buyer_name.required' => 'Nama pembeli wajib diisi.',
            'buyer_phone.required' => 'Nomor telepon pembeli wajib diisi.',
            'buyer_id_number.required' => 'Nomor identitas (NIK/KTP) pembeli wajib dilampirkan.',
            'items.required' => 'Pilih minimal 1 item obat.',
        ];
    }
}
