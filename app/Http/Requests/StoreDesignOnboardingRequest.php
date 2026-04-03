<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDesignOnboardingRequest extends FormRequest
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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'selected_variant' => ['required', 'integer', 'in:1,2'],
            'selected_color' => ['required', 'string', 'in:#4B2976,#1E40AF,#047857,#EA580C,#DB2777'],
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
            'selected_variant.required' => 'Please select a card design variant.',
            'selected_variant.in' => 'Invalid card design variant selected.',
            'selected_color.required' => 'Please select a color theme.',
            'selected_color.in' => 'Invalid color theme selected.',
        ];
    }
}
