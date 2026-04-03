<?php

namespace App\Http\Requests;

use App\Enums\OrganizationPermission;
use App\Models\OrganizationInvitation;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InviteAdminRequest extends FormRequest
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
        $validPermissions = array_map(
            fn ($p) => $p->value,
            OrganizationPermission::adminAssignablePermissions()
        );

        return [
            'email' => ['required', 'email', 'max:255'],
            'permissions' => ['array'],
            'permissions.*' => ['string', Rule::in($validPermissions)],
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

            // Check if there's already a pending admin invitation for this email
            $pendingInvitation = OrganizationInvitation::query()
                ->where('organization_id', $organization->id)
                ->where('email', $email)
                ->where('role', 'admin')
                ->pending()
                ->exists();

            if ($pendingInvitation) {
                $validator->errors()->add('email', 'An admin invitation has already been sent to this email address.');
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
            'permissions.array' => 'Permissions must be an array.',
            'permissions.*.in' => 'Invalid permission selected.',
        ];
    }

    /**
     * Get the validated permissions as enum values.
     *
     * @return array<string>
     */
    public function getPermissions(): array
    {
        return $this->validated('permissions') ?? [];
    }
}
