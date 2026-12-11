<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StockInRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'product_id' => ['required', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'total_capital' => ['nullable', 'numeric', 'min:0'],
            'record_capital_expense' => ['nullable', 'boolean'],
            'payment_method' => ['nullable', 'in:cash,transfer,qris'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Custom attribute names for Indonesian messages.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'product_id' => 'Produk',
            'quantity' => 'Jumlah Masuk',
            'cost_price' => 'Harga Beli / Modal per Pcs',
            'total_capital' => 'Total Modal Dikeluarkan',
            'payment_method' => 'Metode Pembayaran Modal',
            'reference_number' => 'Nomor Referensi / Faktur',
            'notes' => 'Catatan',
        ];
    }
}
