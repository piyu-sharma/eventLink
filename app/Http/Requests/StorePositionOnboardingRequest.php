<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePositionOnboardingRequest extends FormRequest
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
            'job_title' => ['nullable', 'string', 'max:255'],
            'organization' => ['nullable', 'string', 'max:255'],
            'based_location' => ['nullable', 'string', 'max:255'],
            'gender' => ['nullable', 'string', Rule::in(['Male', 'Female', 'LGBTQ+', 'Prefer not to say'])],
            'birthday' => ['nullable', 'date', 'before:today'],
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
            'gender.in' => 'Please select a valid gender option.',
            'birthday.date' => 'Please enter a valid date.',
            'birthday.before' => 'Birthday must be in the past.',
        ];
    }
}
