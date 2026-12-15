<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Pengaturan nota (footer + tampilan nota).
 */
class ReceiptSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('settings.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'receipt_show_logo' => $this->boolean('receipt_show_logo'),
            'receipt_show_cashier' => $this->boolean('receipt_show_cashier'),
        ]);
    }

    public function rules(): array
    {
        return [
            'receipt_footer' => ['nullable', 'string', 'max:500'],
            'receipt_show_logo' => ['boolean'],
            'receipt_show_cashier' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'receipt_footer.max' => 'Teks penutup nota maksimal 500 karakter.',
        ];
    }

    public function attributes(): array
    {
        return [
            'receipt_footer' => 'teks penutup nota',
        ];
    }
}
