<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SettingRequest extends FormRequest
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
            'store_name' => ['required', 'string', 'max:150'],
            'store_phone' => ['nullable', 'string', 'max:50'],
            'store_email' => ['nullable', 'email', 'max:100'],
            'receipt_footer' => ['nullable', 'string', 'max:500'],
            'receipt_paper_size' => ['required', 'in:58mm,80mm'],
            'thermal_printer_mode' => ['nullable', 'in:browser,windows_raw,network'],
            'thermal_printer_name' => ['nullable', 'string', 'max:200'],
            'thermal_printer_host' => ['nullable', 'string', 'max:150'],
            'thermal_printer_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'thermal_auto_cut' => ['nullable', 'boolean'],
            'thermal_open_drawer' => ['nullable', 'boolean'],
            'tax_enabled' => ['nullable', 'boolean'],
            'tax_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'currency' => ['nullable', 'string', 'max:10'],
            'timezone' => ['nullable', 'string', 'max:50'],
            'default_min_stock' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'initial_capital' => ['nullable', 'numeric', 'min:0'],
            'store_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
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
            'store_name' => 'Nama Toko Pet Shop',
            'store_phone' => 'Nomor Telepon Toko',
            'store_email' => 'Email Toko',
            'receipt_footer' => 'Catatan Kaki Struk',
            'receipt_paper_size' => 'Ukuran Kertas Struk',
            'thermal_printer_mode' => 'Mode Printer Thermal',
            'thermal_printer_name' => 'Nama Printer Thermal Windows',
            'thermal_printer_host' => 'Alamat IP Printer Thermal',
            'thermal_printer_port' => 'Port Printer Thermal',
            'thermal_auto_cut' => 'Potong Kertas Otomatis',
            'thermal_open_drawer' => 'Buka Laci Kasir Otomatis',
            'tax_enabled' => 'Status Pajak',
            'tax_percentage' => 'Persentase Pajak',
            'currency' => 'Mata Uang',
            'default_min_stock' => 'Batas Stok Menipis Default',
            'initial_capital' => 'Modal Awal Usaha',
            'store_logo' => 'Logo Toko',
        ];
    }
}
