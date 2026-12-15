<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi tambah/ubah pelanggan.
 */
class CustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('customers.manage') ?? false;
    }

    /**
     * Nomor HP dinormalisasi lebih dulu supaya "+62 812-3456-7890" dan
     * "0812345678 90" dianggap sama saat dicek keunikannya.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'phone' => nomor_hp_indo($this->input('phone')),
            'email' => $this->filled('email') ? $this->input('email') : null,
        ]);
    }

    public function rules(): array
    {
        $customer = $this->route('customer');

        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => [
                'required',
                'string',
                'regex:/^08[1-9][0-9]{6,12}$/',
                // Pelanggan yang sudah dihapus (soft delete) tidak menghalangi
                // pemakaian nomor HP yang sama.
                Rule::unique('customers', 'phone')->whereNull('deleted_at')->ignore($customer?->id),
            ],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama pelanggan wajib diisi.',
            'name.max' => 'Nama pelanggan maksimal 100 karakter.',

            'phone.required' => 'Nomor HP pelanggan wajib diisi.',
            'phone.regex' => 'Nomor HP tidak valid. Gunakan format Indonesia, contoh 08123456789.',
            'phone.unique' => 'Nomor HP ini sudah terdaftar untuk pelanggan lain.',

            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 150 karakter.',

            'address.max' => 'Alamat maksimal 500 karakter.',
            'notes.max' => 'Catatan maksimal 500 karakter.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama pelanggan',
            'phone' => 'nomor HP',
            'email' => 'email',
            'address' => 'alamat',
            'notes' => 'catatan',
        ];
    }
}
