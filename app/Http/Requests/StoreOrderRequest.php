<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi pembuatan order dari POS. Aturan yang sama tetap dicek ulang
 * di OrderService (min_qty, satuan, ketersediaan layanan) karena validasi
 * di sini hanya soal bentuk input.
 */
class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('orders.create');
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.service_id' => ['required', 'integer', 'exists:services,id'],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
            'items.*.notes' => ['nullable', 'string', 'max:200'],
            'express_flag' => ['boolean'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
            'internal_notes' => ['nullable', 'string', 'max:500'],

            // Data pembayaran opsional — dikirim bersamaan saat "Simpan & Bayar".
            'payment' => ['nullable', 'array'],
            'payment.method' => ['required_with:payment', 'in:cash,transfer,qris,ewallet'],
            'payment.amount' => ['required_with:payment', 'numeric', 'gt:0'],
            'payment.reference' => ['nullable', 'string', 'max:100'],
            'payment.notes' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function attributes(): array
    {
        return [
            'customer_id' => 'pelanggan',
            'items' => 'daftar layanan',
            'items.*.service_id' => 'layanan',
            'items.*.qty' => 'jumlah',
            'express_flag' => 'mode express',
            'discount_amount' => 'nominal diskon',
            'discount_percent' => 'persentase diskon',
            'payment.method' => 'metode pembayaran',
            'payment.amount' => 'nominal pembayaran',
            'payment.reference' => 'nomor referensi',
        ];
    }

    public function messages(): array
    {
        return [
            'customer_id.required' => 'Pilih pelanggan terlebih dahulu.',
            'customer_id.exists' => 'Pelanggan yang dipilih tidak ditemukan.',
            'items.required' => 'Tambahkan minimal satu layanan ke keranjang.',
            'items.min' => 'Tambahkan minimal satu layanan ke keranjang.',
            'items.*.qty.gt' => 'Jumlah setiap layanan harus lebih dari 0.',
            'items.*.service_id.exists' => 'Ada layanan yang tidak valid di keranjang.',
            'discount_percent.max' => 'Diskon persen tidak boleh lebih dari 100%.',
            'payment.amount.gt' => 'Nominal pembayaran harus lebih dari 0.',
        ];
    }

    /**
     * Diskon hanya boleh diisi salah satu: nominal ATAU persen.
     * Kalau keduanya terisi, persen yang dipakai (dan nominal dikosongkan).
     */
    protected function prepareForValidation(): void
    {
        $persen = (float) $this->input('discount_percent', 0);

        if ($persen > 0) {
            $this->merge(['discount_amount' => 0]);
        } else {
            $this->merge(['discount_percent' => 0]);
        }

        $this->merge([
            'express_flag' => $this->boolean('express_flag'),
        ]);
    }
}
