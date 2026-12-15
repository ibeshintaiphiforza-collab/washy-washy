<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Profil outlet: identitas, logo, dan persentase pajak.
 */
class OutletSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('settings.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_string($this->input('name')) ? trim($this->input('name')) : $this->input('name'),
            'code' => is_string($this->input('code')) ? strtoupper(trim($this->input('code'))) : $this->input('code'),
            'email' => $this->filled('email') ? $this->input('email') : null,
            'phone' => $this->filled('phone') ? nomor_hp_indo($this->input('phone')) : null,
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
        $outletId = $this->route('outlet')?->id ?? $this->input('outlet_id');

        return [
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:20', 'alpha_dash', Rule::unique('outlets', 'code')->ignore($outletId)],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'regex:/^0[1-9][0-9]{6,13}$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'tax_percent' => ['required', 'numeric', 'min:0', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama outlet wajib diisi.',
            'name.max' => 'Nama outlet maksimal 100 karakter.',

            'code.required' => 'Kode outlet wajib diisi.',
            'code.alpha_dash' => 'Kode outlet hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.',
            'code.unique' => 'Kode outlet ini sudah dipakai.',
            'code.max' => 'Kode outlet maksimal 20 karakter.',

            'address.max' => 'Alamat maksimal 500 karakter.',
            'phone.regex' => 'Nomor HP tidak valid. Gunakan format Indonesia, contoh 08123456789.',
            'email.email' => 'Format email tidak valid.',

            'logo.image' => 'Logo harus berupa berkas gambar.',
            'logo.mimes' => 'Logo harus berformat JPG, PNG, atau WebP.',
            'logo.max' => 'Ukuran logo maksimal 2MB.',

            'tax_percent.required' => 'Persentase pajak wajib diisi.',
            'tax_percent.numeric' => 'Persentase pajak harus berupa angka.',
            'tax_percent.min' => 'Persentase pajak tidak boleh negatif.',
            'tax_percent.max' => 'Persentase pajak maksimal 100%.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama outlet',
            'code' => 'kode outlet',
            'address' => 'alamat',
            'phone' => 'nomor HP',
            'email' => 'email',
            'logo' => 'logo',
            'tax_percent' => 'persentase pajak',
        ];
    }
}
