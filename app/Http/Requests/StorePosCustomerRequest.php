<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Pelanggan baru yang dibuat cepat dari dalam POS: hanya nama dan nomor HP
 * yang wajib, sisanya opsional supaya kasir tidak menahan antrean.
 */
class StorePosCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('customers.manage');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^(\+?62|0)8[0-9]{7,13}$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:300'],
            'notes' => ['nullable', 'string', 'max:300'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama pelanggan',
            'phone' => 'nomor HP',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama pelanggan wajib diisi.',
            'name.max' => 'Nama pelanggan maksimal 100 karakter.',
            'phone.required' => 'Nomor HP pelanggan wajib diisi.',
            'phone.regex' => 'Format nomor HP tidak wajar. Contoh yang benar: 081234567890.',
            'email.email' => 'Format email tidak valid.',
        ];
    }

    /** Normalisasi nomor HP ke format 08xxxxxxxxxx sebelum divalidasi & disimpan. */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'phone' => nomor_hp_indo($this->input('phone')),
        ]);
    }
}
