<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Validasi tambah/ubah pengguna.
 *
 * Saat mengubah data, field password boleh dikosongkan — artinya password
 * lama tetap dipakai.
 */
class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('users.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_string($this->input('name')) ? trim($this->input('name')) : $this->input('name'),
            'username' => is_string($this->input('username')) ? trim($this->input('username')) : $this->input('username'),
            'email' => $this->filled('email') ? $this->input('email') : null,
            'phone' => $this->filled('phone') ? nomor_hp_indo($this->input('phone')) : null,
            'outlet_id' => $this->filled('outlet_id') ? $this->input('outlet_id') : null,
            'password' => $this->filled('password') ? $this->input('password') : null,
            'is_active' => $this->has('is_active') ? $this->boolean('is_active') : true,
        ]);
    }

    public function rules(): array
    {
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:100'],
            'username' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                Rule::unique('users', 'username')->ignore($user?->id),
            ],
            'email' => [
                'nullable',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($user?->id),
            ],
            'phone' => ['nullable', 'string', 'regex:/^0[1-9][0-9]{6,13}$/'],

            // Saat tambah wajib; saat ubah opsional (kosong = tidak diubah).
            'password' => $user
                ? ['nullable', 'confirmed', Password::min(8)]
                : ['required', 'confirmed', Password::min(8)],

            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')],
            'outlet_id' => ['nullable', 'integer', Rule::exists('outlets', 'id')],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.max' => 'Nama lengkap maksimal 100 karakter.',

            'username.required' => 'Username wajib diisi.',
            'username.max' => 'Username maksimal 50 karakter.',
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.',
            'username.unique' => 'Username ini sudah dipakai pengguna lain.',

            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 150 karakter.',
            'email.unique' => 'Email ini sudah dipakai pengguna lain.',

            'phone.regex' => 'Nomor HP tidak valid. Gunakan format Indonesia, contoh 08123456789.',

            'password.required' => 'Password wajib diisi untuk pengguna baru.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password.min' => 'Password minimal 8 karakter.',

            'role_id.required' => 'Role pengguna wajib dipilih.',
            'role_id.exists' => 'Role yang dipilih tidak ditemukan.',

            'outlet_id.exists' => 'Outlet yang dipilih tidak ditemukan.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama lengkap',
            'username' => 'username',
            'email' => 'email',
            'phone' => 'nomor HP',
            'password' => 'password',
            'role_id' => 'role',
            'outlet_id' => 'outlet',
        ];
    }

    /** Data yang siap disimpan (tanpa password kosong). */
    public function dataUser(): array
    {
        $data = $this->safe()->only([
            'name', 'username', 'email', 'phone', 'role_id', 'outlet_id', 'is_active',
        ]);

        if ($this->filled('password')) {
            // Cast 'hashed' pada model User yang meng-hash nilainya.
            $data['password'] = $this->validated('password');
        }

        return $data;
    }

    /** Dipakai view untuk mengetahui mode tambah/ubah. */
    public function isUpdate(): bool
    {
        return $this->route('user') instanceof User;
    }
}
