<?php

namespace App\Http\Requests;

use App\Models\Expense;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('expenses.manage');
    }

    public function rules(): array
    {
        return [
            'category' => ['required', 'string', Rule::in(Expense::CATEGORIES)],
            'description' => ['required', 'string', 'max:150'],
            'amount' => ['required', 'numeric', 'min:1'],
            'expense_date' => ['required', 'date', 'before_or_equal:today'],
        ];
    }

    public function attributes(): array
    {
        return [
            'category' => 'kategori',
            'description' => 'keterangan',
            'amount' => 'nominal',
            'expense_date' => 'tanggal pengeluaran',
        ];
    }

    public function messages(): array
    {
        return [
            'category.required' => 'Pilih kategori pengeluaran terlebih dahulu.',
            'category.in' => 'Kategori pengeluaran yang dipilih tidak valid.',
            'description.required' => 'Keterangan pengeluaran wajib diisi.',
            'description.max' => 'Keterangan maksimal 150 karakter.',
            'amount.required' => 'Nominal pengeluaran wajib diisi.',
            'amount.numeric' => 'Nominal pengeluaran harus berupa angka.',
            'amount.min' => 'Nominal pengeluaran minimal Rp 1.',
            'expense_date.required' => 'Tanggal pengeluaran wajib diisi.',
            'expense_date.date' => 'Tanggal pengeluaran tidak valid.',
            'expense_date.before_or_equal' => 'Tanggal pengeluaran tidak boleh di masa depan.',
        ];
    }
}
