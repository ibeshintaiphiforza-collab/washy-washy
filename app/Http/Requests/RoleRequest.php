<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi role beserta daftar permission-nya.
 */
class RoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('roles.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_string($this->input('name')) ? trim($this->input('name')) : $this->input('name'),
            'slug' => is_string($this->input('slug')) ? trim($this->input('slug')) : $this->input('slug'),
            'permissions' => array_values(array_map('intval', (array) $this->input('permissions', []))),
        ]);
    }

    public function rules(): array
    {
        $role = $this->route('role');

        return [
            'name' => ['required', 'string', 'max:60'],
            'slug' => [
                'required',
                'string',
                'max:60',
                'alpha_dash',
                Rule::unique('roles', 'slug')->ignore($role?->id),
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['array'],
            'permissions.*' => ['integer', Rule::exists('permissions', 'id')],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama role wajib diisi.',
            'name.max' => 'Nama role maksimal 60 karakter.',

            'slug.required' => 'Slug role wajib diisi.',
            'slug.max' => 'Slug role maksimal 60 karakter.',
            'slug.alpha_dash' => 'Slug hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.',
            'slug.unique' => 'Slug role ini sudah dipakai.',

            'description.max' => 'Deskripsi maksimal 255 karakter.',

            'permissions.array' => 'Daftar permission tidak valid.',
            'permissions.*.exists' => 'Ada permission yang tidak dikenal.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama role',
            'slug' => 'slug',
            'description' => 'deskripsi',
            'permissions' => 'permission',
        ];
    }
}
