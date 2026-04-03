<?php

namespace App\Http\Requests;

use App\Models\OrganizationInvitation;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class InviteCoOwnerRequest extends FormRequest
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
            'email' => ['required', 'email', 'max:255'],
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $organization = $this->route('organization');
            $email = $this->input('email');

            // Check if user with this email is already a member
            $user = User::where('email', $email)->first();
            if ($user && $organization->users()->where('user_id', $user->id)->exists()) {
                $validator->errors()->add('email', 'This user is already a member of the organization.');

                return;
            }

            // Check if there's already a pending invitation
            $pendingInvitation = OrganizationInvitation::query()
                ->where('organization_id', $organization->id)
                ->where('email', $email)
                ->where('role', 'co_owner')
                ->pending()
                ->exists();

            if ($pendingInvitation) {
                $validator->errors()->add('email', 'An invitation has already been sent to this email address.');

                return;
            }

            // Check if organization already has a co-owner
            if ($organization->coOwner()->exists()) {
                $validator->errors()->add('email', 'This organization already has a co-owner.');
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
            'email.required' => 'Please enter an email address.',
            'email.email' => 'Please enter a valid email address.',
            'email.max' => 'Email address cannot exceed 255 characters.',
        ];
    }
}
