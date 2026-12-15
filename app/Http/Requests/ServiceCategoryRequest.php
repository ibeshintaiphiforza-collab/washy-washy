<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi kategori layanan. Dipakai untuk modal tambah maupun ubah.
 */
class ServiceCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('services.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_string($this->input('name')) ? trim($this->input('name')) : $this->input('name'),
            'is_active' => $this->has('is_active') ? $this->boolean('is_active') : true,
        ]);
    }

    public function rules(): array
    {
        return [
            // Nama harus unik karena slug diturunkan darinya.
            'name' => [
                'required',
                'string',
                'max:60',
                Rule::unique('service_categories', 'name')->ignore($this->route('serviceCategory')?->id),
            ],
            'icon' => ['nullable', 'string', 'max:60'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.max' => 'Nama kategori maksimal 60 karakter.',
            'name.unique' => 'Nama kategori ini sudah dipakai.',
            'icon.max' => 'Nama ikon maksimal 60 karakter.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama kategori',
            'icon' => 'ikon',
        ];
    }
}
