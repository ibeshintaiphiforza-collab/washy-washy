<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('payments.process');
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'gt:0'],
            'method' => ['required', 'in:cash,transfer,qris,ewallet'],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:200'],
            'paid_at' => ['nullable', 'date'],
        ];
    }

    public function attributes(): array
    {
        return [
            'amount' => 'nominal pembayaran',
            'method' => 'metode pembayaran',
            'reference' => 'nomor referensi',
            'paid_at' => 'waktu pembayaran',
        ];
    }

    public function messages(): array
    {
        return [
            'amount.required' => 'Nominal pembayaran wajib diisi.',
            'amount.gt' => 'Nominal pembayaran harus lebih dari 0.',
            'method.required' => 'Pilih metode pembayaran.',
            'method.in' => 'Metode pembayaran tidak dikenali.',
        ];
    }
}
