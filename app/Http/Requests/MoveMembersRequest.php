<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MoveMembersRequest extends FormRequest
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
            'moves' => ['required', 'array', 'min:1'],
            'moves.*.userId' => ['required', 'uuid', 'exists:users,id'],
            'moves.*.fromTeamId' => ['required', 'uuid', 'exists:teams,id'],
            'moves.*.toTeamId' => ['required', 'uuid', 'exists:teams,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'moves.required' => 'At least one member move is required.',
            'moves.min' => 'At least one member move is required.',
            'moves.*.userId.required' => 'User ID is required for each move.',
            'moves.*.userId.exists' => 'The specified user does not exist.',
            'moves.*.fromTeamId.required' => 'Source team ID is required for each move.',
            'moves.*.fromTeamId.exists' => 'The source team does not exist.',
            'moves.*.toTeamId.required' => 'Destination team ID is required for each move.',
            'moves.*.toTeamId.exists' => 'The destination team does not exist.',
        ];
    }
}
