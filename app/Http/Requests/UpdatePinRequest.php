<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePinRequest extends FormRequest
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
            'current_pin' => ['required', 'digits:4'],
            'new_pin' => ['required', 'digits:4', 'confirmed'],
            'new_pin_confirmation' => ['required', 'digits:4'],
        ];
    }

    /**
     * Custom attribute names for Indonesian validation messages.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'current_pin' => 'PIN Saat Ini',
            'new_pin' => 'PIN Baru',
            'new_pin_confirmation' => 'Konfirmasi PIN Baru',
        ];
    }

    /**
     * Custom error messages for PIN fields.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_pin.required' => 'PIN saat ini wajib diisi.',
            'current_pin.digits' => 'PIN saat ini harus terdiri dari 4 digit angka.',
            'new_pin.required' => 'PIN baru wajib diisi.',
            'new_pin.digits' => 'PIN baru harus terdiri dari 4 digit angka.',
            'new_pin.confirmed' => 'Konfirmasi PIN baru tidak cocok.',
            'new_pin_confirmation.required' => 'Konfirmasi PIN baru wajib diisi.',
            'new_pin_confirmation.digits' => 'Konfirmasi PIN baru harus terdiri dari 4 digit angka.',
        ];
    }
}
