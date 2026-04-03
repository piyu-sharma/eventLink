<?php

namespace App\Http\Requests;

use App\Models\OrganizationInvitation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class InviteOrganizationMembersRequest extends FormRequest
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
            'emails' => ['required', 'array', 'min:1'],
            'emails.*' => ['email', 'max:255'],
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $organization = $this->route('organization');
            $emails = $this->input('emails', []);

            foreach ($emails as $index => $email) {
                // Cannot invite yourself
                if (strtolower($email) === strtolower(auth()->user()->email)) {
                    $validator->errors()->add("emails.{$index}", 'You cannot invite yourself.');

                    return;
                }

                // Check if already org member
                if ($organization->users()->where('email', $email)->exists()) {
                    $validator->errors()->add("emails.{$index}", 'This email is already an organization member.');

                    return;
                }

                // Check for pending invitation
                if (OrganizationInvitation::where('organization_id', $organization->id)
                    ->where('email', $email)
                    ->pending()
                    ->exists()) {
                    $validator->errors()->add("emails.{$index}", 'This email already has a pending invitation.');

                    return;
                }
            }
        });
    }

    /**
     * Get custom error messages for validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'emails.required' => 'Please enter at least one email address.',
            'emails.min' => 'Please enter at least one email address.',
            'emails.*.email' => 'Please enter valid email addresses.',
            'emails.*.max' => 'Email addresses cannot exceed 255 characters.',
        ];
    }
}
