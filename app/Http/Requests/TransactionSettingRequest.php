<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Pengaturan transaksi: format invoice & pembayaran sebagian.
 */
class TransactionSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('settings.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'invoice_prefix' => is_string($this->input('invoice_prefix')) ? strtoupper(trim($this->input('invoice_prefix'))) : $this->input('invoice_prefix'),
            'invoice_format' => is_string($this->input('invoice_format')) ? trim($this->input('invoice_format')) : $this->input('invoice_format'),
            'allow_partial_payment' => $this->boolean('allow_partial_payment'),
            'tax_percent' => $this->angka('tax_percent') ?? 0,
        ]);
    }

    private function angka(string $key): ?float
    {
        $nilai = $this->input($key);

        if ($nilai === null || $nilai === '') {
            return null;
        }

        if (is_string($nilai)) {
            $nilai = str_replace(['.', ' ', ','], ['', '', '.'], $nilai);
        }

        return is_numeric($nilai) ? (float) $nilai : null;
    }

    public function rules(): array
    {
        return [
            'invoice_prefix' => ['required', 'string', 'max:10', 'alpha_dash'],
            'invoice_format' => ['required', 'string', 'max:60'],
            'allow_partial_payment' => ['boolean'],
            // Pajak disimpan di kolom outlet, ikut diatur dari tab ini.
            'tax_percent' => ['required', 'numeric', 'min:0', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'invoice_prefix.required' => 'Awalan nomor invoice wajib diisi.',
            'invoice_prefix.alpha_dash' => 'Awalan invoice hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.',
            'invoice_prefix.max' => 'Awalan invoice maksimal 10 karakter.',

            'invoice_format.required' => 'Format nomor invoice wajib diisi.',
            'invoice_format.max' => 'Format nomor invoice maksimal 60 karakter.',

            'tax_percent.required' => 'Persentase pajak wajib diisi.',
            'tax_percent.numeric' => 'Persentase pajak harus berupa angka.',
            'tax_percent.min' => 'Persentase pajak tidak boleh negatif.',
            'tax_percent.max' => 'Persentase pajak maksimal 100%.',
        ];
    }

    public function attributes(): array
    {
        return [
            'invoice_prefix' => 'awalan invoice',
            'invoice_format' => 'format invoice',
            'tax_percent' => 'persentase pajak',
        ];
    }
}
