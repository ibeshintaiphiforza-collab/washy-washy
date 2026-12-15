<?php

namespace App\Http\Requests;

/**
 * Perbarui order yang belum diproses. Aturannya sama dengan pembuatan order,
 * tapi pelanggan boleh tidak diubah.
 */
class UpdateOrderRequest extends StoreOrderRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('orders.update');
    }

    public function rules(): array
    {
        $aturan = parent::rules();

        // Data pembayaran tidak ikut di form edit.
        unset($aturan['payment'], $aturan['payment.method'], $aturan['payment.amount'],
            $aturan['payment.reference'], $aturan['payment.notes']);

        return $aturan;
    }
}
