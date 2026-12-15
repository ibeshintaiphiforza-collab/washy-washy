<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Validasi penambahan/pengurangan poin loyalitas pelanggan.
 */
class CustomerPointRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('customers.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'points' => ['required', 'integer', 'not_in:0', 'between:-100000,100000'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Poin boleh negatif, tapi hasil akhirnya tidak boleh di bawah nol.
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $customer = $this->route('customer');
                $points = (int) $this->input('points');

                if ($customer && ($customer->loyalty_points + $points) < 0) {
                    $validator->errors()->add(
                        'points',
                        'Poin tidak boleh menjadi negatif. Poin pelanggan saat ini '.number_format($customer->loyalty_points, 0, ',', '.').'.',
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'points.required' => 'Jumlah poin wajib diisi.',
            'points.integer' => 'Jumlah poin harus berupa angka bulat.',
            'points.not_in' => 'Jumlah poin tidak boleh nol.',
            'points.between' => 'Jumlah poin dalam satu kali perubahan maksimal 100.000.',
            'note.max' => 'Keterangan maksimal 255 karakter.',
        ];
    }

    public function attributes(): array
    {
        return [
            'points' => 'jumlah poin',
            'note' => 'keterangan',
        ];
    }
}
