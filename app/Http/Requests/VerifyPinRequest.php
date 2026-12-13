<?php

namespace App\Http\Requests;

use App\Services\PinAccessService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifyPinRequest extends FormRequest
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
            'feature' => ['required', 'string', Rule::in(array_keys(PinAccessService::PROTECTED_FEATURES))],
            'pin' => ['required', 'digits:4'],
            'intended_url' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Get custom error messages for validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pin.required' => 'Masukkan PIN 4 digit terlebih dahulu.',
            'pin.digits' => 'PIN harus terdiri dari tepat 4 digit angka.',
        ];
    }
}
