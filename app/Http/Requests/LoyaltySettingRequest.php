<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Pengaturan loyalitas: aktif/tidak, nilai rupiah per poin, dan
 * berapa poin yang didapat per transaksi.
 */
class LoyaltySettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('settings.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'loyalty_enabled' => $this->boolean('loyalty_enabled'),
            'loyalty_amount_per_point' => $this->angka('loyalty_amount_per_point'),
            'loyalty_points_per_earn' => $this->angka('loyalty_points_per_earn'),
        ]);
    }

    private function angka(string $key): ?int
    {
        $nilai = $this->input($key);

        if ($nilai === null || $nilai === '') {
            return null;
        }

        if (is_string($nilai)) {
            $nilai = str_replace(['.', ' ', ','], '', $nilai);
        }

        return is_numeric($nilai) ? (int) $nilai : null;
    }

    public function rules(): array
    {
        return [
            'loyalty_enabled' => ['boolean'],
            'loyalty_amount_per_point' => ['required', 'integer', 'min:1', 'max:100000000'],
            'loyalty_points_per_earn' => ['required', 'integer', 'min:1', 'max:1000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                // Kalau loyalitas diaktifkan, kedua angka harus masuk akal.
                if ($this->boolean('loyalty_enabled') && (int) $this->input('loyalty_amount_per_point') < 1) {
                    $validator->errors()->add('loyalty_amount_per_point', 'Nilai rupiah per poin minimal Rp 1.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'loyalty_amount_per_point.required' => 'Nilai rupiah per poin wajib diisi.',
            'loyalty_amount_per_point.integer' => 'Nilai rupiah per poin harus berupa angka bulat.',
            'loyalty_amount_per_point.min' => 'Nilai rupiah per poin minimal Rp 1.',
            'loyalty_amount_per_point.max' => 'Nilai rupiah per poin terlalu besar.',

            'loyalty_points_per_earn.required' => 'Jumlah poin per transaksi wajib diisi.',
            'loyalty_points_per_earn.integer' => 'Jumlah poin per transaksi harus berupa angka bulat.',
            'loyalty_points_per_earn.min' => 'Jumlah poin per transaksi minimal 1.',
            'loyalty_points_per_earn.max' => 'Jumlah poin per transaksi maksimal 1.000.',
        ];
    }

    public function attributes(): array
    {
        return [
            'loyalty_amount_per_point' => 'nilai rupiah per poin',
            'loyalty_points_per_earn' => 'jumlah poin per transaksi',
        ];
    }
}
