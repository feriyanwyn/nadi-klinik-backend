<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreVisitRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'mode' => ['required', 'in:existing,new,member,non_member,new_member'],
            'patient_id' => ['nullable', 'required_if:mode,existing,member', 'exists:patients,id'],
            'name' => ['nullable', 'required_if:mode,new,non_member,new_member', 'string', 'max:255'],
            'nik' => ['nullable', 'string', 'max:20'],
            'gender' => ['nullable', 'in:L,P'],
            'birth_date' => ['nullable', 'date'],
            'phone' => ['nullable', 'required_if:mode,new,non_member,new_member', 'string', 'max:25'],
            'address' => ['nullable', 'string', 'max:500'],
            'allergies' => ['nullable', 'string', 'max:500'],
            'doctor_id' => ['nullable', 'exists:users,id'],
            'member_tier' => ['nullable', 'in:silver,gold,platinum'],
            'member_discount' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'patient_id.required_if' => 'Silakan pilih pasien terlebih dahulu.',
            'name.required_if' => 'Nama lengkap pasien wajib diisi.',
            'phone.required_if' => 'Nomor telepon pasien wajib diisi.',
        ];
    }
}
