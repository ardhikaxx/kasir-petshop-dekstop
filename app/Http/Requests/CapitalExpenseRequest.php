<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CapitalExpenseRequest extends FormRequest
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
            'expense_date' => ['required', 'date'],
            'category' => ['required', 'in:operasional,kulakan,modal_awal,lainnya'],
            'title' => ['required', 'string', 'max:200'],
            'amount' => ['required', 'numeric', 'min:1'],
            'payment_method' => ['required', 'in:cash,transfer,qris'],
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
            'expense_date' => 'Tanggal Pengeluaran',
            'category' => 'Kategori Modal / Pengeluaran',
            'title' => 'Keterangan / Nama Modal',
            'amount' => 'Nominal Modal Dikeluarkan',
            'payment_method' => 'Metode Pembayaran',
            'notes' => 'Catatan',
        ];
    }
}
