<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreVisitPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'method' => ['required', 'in:cash,transfer,qris,gratis,member,piutang'],
            'use_promo' => ['required', 'in:ya,tidak'],
            'promo_id' => ['nullable', 'required_if:use_promo,ya', 'exists:promos,id'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'method.required' => 'Metode pembayaran wajib dipilih.',
            'promo_id.required_if' => 'Silakan pilih promo yang berlaku.',
        ];
    }
}
