<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTeamRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'modules' => ['nullable', 'array'],
            'modules.*.authorization_id' => ['required_with:modules', 'uuid', 'exists:organization_authorizations,id'],
            'modules.*.permission_level' => ['required_with:modules', 'string', 'in:view,edit'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Please enter a team name.',
            'name.max' => 'Team name cannot exceed 255 characters.',
            'description.max' => 'Description cannot exceed 1000 characters.',
            'modules.*.authorization_id.exists' => 'The selected module is invalid.',
            'modules.*.permission_level.in' => 'Permission level must be either view or edit.',
        ];
    }
}
