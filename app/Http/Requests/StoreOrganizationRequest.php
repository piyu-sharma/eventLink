<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrganizationRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'organization_type' => ['required', 'string', 'in:company,non-profit,educational,government,other'],
            'description' => ['nullable', 'string', 'max:1000'],
            'logo_url' => ['nullable', 'url', 'max:500'],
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
            'name.required' => 'Please enter an organization name.',
            'name.max' => 'Organization name cannot exceed 255 characters.',
            'organization_type.required' => 'Please select an organization type.',
            'organization_type.in' => 'Please select a valid organization type.',
            'description.max' => 'Description cannot exceed 1000 characters.',
            'logo_url.url' => 'Please enter a valid URL for the logo.',
            'logo_url.max' => 'Logo URL cannot exceed 500 characters.',
        ];
    }
}
