<?php

namespace App\Http\Requests;

use App\Support\ServiceUnit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validasi tambah/ubah layanan (harga, durasi, express, satuan).
 */
class ServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('services.manage') ?? false;
    }

    /**
     * Checkbox tidak dikirim browser saat tidak dicentang, dan kolom harga
     * bertipe teks — rapikan dulu sebelum divalidasi.
     */
    protected function prepareForValidation(): void
    {
        $expressTersedia = $this->boolean('is_express_available');

        $this->merge([
            'is_express_available' => $expressTersedia,
            'is_active' => $this->boolean('is_active'),
            'price' => $this->angka('price'),
            'express_price' => $expressTersedia ? $this->angka('express_price') : null,
            'express_duration_hours' => $expressTersedia ? $this->angka('express_duration_hours') : null,
            'duration_hours' => $this->angka('duration_hours'),
            'min_qty' => $this->angka('min_qty'),
        ]);
    }

    /** Ubah "25.000" / "25000" / "" menjadi float atau null. */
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
            'service_category_id' => ['required', 'integer', Rule::exists('service_categories', 'id')],
            'name' => ['required', 'string', 'max:100'],

            'unit' => ['required', Rule::in(array_column(ServiceUnit::cases(), 'value'))],

            'price' => ['required', 'numeric', 'gt:0', 'max:99999999999'],
            'duration_hours' => ['required', 'integer', 'gt:0', 'max:8760'],

            'is_express_available' => ['boolean'],
            // Wajib diisi hanya kalau layanan menyediakan mode express.
            'express_price' => ['required_if:is_express_available,true', 'nullable', 'numeric', 'gt:0', 'max:99999999999'],
            'express_duration_hours' => ['required_if:is_express_available,true', 'nullable', 'integer', 'gt:0', 'max:8760'],

            'min_qty' => ['required', 'numeric', 'gt:0', 'max:9999'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * Harga express harus lebih tinggi dari harga reguler, dan durasi
     * express harus lebih cepat — ini yang diharapkan kasir di lapangan.
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty() || ! $this->boolean('is_express_available')) {
                    return;
                }

                if ((float) $this->input('express_price') <= (float) $this->input('price')) {
                    $validator->errors()->add('express_price', 'Harga express harus lebih tinggi dari harga reguler.');
                }

                if ((int) $this->input('express_duration_hours') >= (int) $this->input('duration_hours')) {
                    $validator->errors()->add('express_duration_hours', 'Durasi express harus lebih cepat dari durasi reguler.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'service_category_id.required' => 'Kategori layanan wajib dipilih.',
            'service_category_id.exists' => 'Kategori layanan yang dipilih tidak ditemukan.',

            'name.required' => 'Nama layanan wajib diisi.',
            'name.max' => 'Nama layanan maksimal 100 karakter.',

            'unit.required' => 'Satuan layanan wajib dipilih.',
            'unit.in' => 'Satuan layanan harus kg atau pcs.',

            'price.required' => 'Harga layanan wajib diisi.',
            'price.numeric' => 'Harga layanan harus berupa angka.',
            'price.gt' => 'Harga layanan harus lebih besar dari 0.',

            'duration_hours.required' => 'Estimasi durasi pengerjaan wajib diisi.',
            'duration_hours.integer' => 'Durasi pengerjaan harus berupa angka bulat (jam).',
            'duration_hours.gt' => 'Durasi pengerjaan harus lebih besar dari 0 jam.',

            'express_price.required_if' => 'Harga express wajib diisi karena layanan express diaktifkan.',
            'express_price.numeric' => 'Harga express harus berupa angka.',
            'express_price.gt' => 'Harga express harus lebih besar dari 0.',

            'express_duration_hours.required_if' => 'Durasi express wajib diisi karena layanan express diaktifkan.',
            'express_duration_hours.integer' => 'Durasi express harus berupa angka bulat (jam).',
            'express_duration_hours.gt' => 'Durasi express harus lebih besar dari 0 jam.',

            'min_qty.required' => 'Minimal qty wajib diisi.',
            'min_qty.numeric' => 'Minimal qty harus berupa angka.',
            'min_qty.gt' => 'Minimal qty harus lebih besar dari 0.',

            'description.max' => 'Deskripsi maksimal 500 karakter.',
        ];
    }

    public function attributes(): array
    {
        return [
            'service_category_id' => 'kategori layanan',
            'name' => 'nama layanan',
            'unit' => 'satuan',
            'price' => 'harga',
            'duration_hours' => 'durasi pengerjaan',
            'express_price' => 'harga express',
            'express_duration_hours' => 'durasi express',
            'min_qty' => 'minimal qty',
            'description' => 'deskripsi',
        ];
    }
}
