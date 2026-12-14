<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMedicineStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'mode' => ['required', 'in:restock,new'],
            'medicine_id' => ['nullable', 'required_if:mode,restock', 'exists:medicines,id'],
            'add_stock' => ['nullable', 'required_if:mode,restock', 'integer', 'min:1'],
            'new_price' => ['nullable', 'numeric', 'min:0'],
            'code' => ['nullable', 'required_if:mode,new', 'string', 'max:30', 'unique:medicines,code'],
            'name' => ['nullable', 'required_if:mode,new', 'string', 'max:255'],
            'category' => ['nullable', 'required_if:mode,new', 'in:generik,kecantikan'],
            'unit' => ['nullable', 'required_if:mode,new', 'string', 'max:30'],
            'stock' => ['nullable', 'required_if:mode,new', 'integer', 'min:0'],
            'min_stock' => ['nullable', 'integer', 'min:0'],
            'price' => ['nullable', 'required_if:mode,new', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'medicine_id.required_if' => 'Pilih obat yang ingin ditambah stoknya.',
            'add_stock.required_if' => 'Jumlah tambahan stok wajib diisi.',
            'code.unique' => 'Kode obat sudah terdaftar.',
            'name.required_if' => 'Nama obat wajib diisi.',
            'price.required_if' => 'Harga obat wajib diisi.',
        ];
    }
}
