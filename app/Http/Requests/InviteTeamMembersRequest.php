<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class InviteTeamMembersRequest extends FormRequest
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
            'existingMemberIds' => ['array'],
            'existingMemberIds.*' => ['uuid', 'exists:users,id'],
            'newEmails' => ['array'],
            'newEmails.*' => ['email', 'max:255'],
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $organization = $this->route('organization');
            $team = $this->route('team');
            $memberIds = $this->input('existingMemberIds', []);

            // Validate new emails don't include current user (only for regular members)
            $currentUser = auth()->user();
            $currentUserRole = $organization->users()
                ->where('users.id', $currentUser->id)
                ->first()?->pivot?->role;

            // Only block self-invite for regular members (owners/co-owners/admins can be in multiple teams)
            if (! in_array($currentUserRole, ['owner', 'co_owner', 'admin'])) {
                foreach ($this->input('newEmails', []) as $email) {
                    if (strtolower($email) === strtolower($currentUser->email)) {
                        $validator->errors()->add('newEmails', 'You cannot invite yourself.');

                        return;
                    }
                }
            }

            if (empty($memberIds)) {
                return;
            }

            // Fetch all data upfront to avoid N+1
            $orgUserIds = $organization->users()->pluck('users.id')->toArray();
            $teamMemberIds = $team->members()->pluck('users.id')->toArray();

            // Get org users with their roles and team counts in one query
            $orgUsers = $organization->users()
                ->whereIn('users.id', $memberIds)
                ->withPivot('role')
                ->withCount(['teams' => fn ($q) => $q->where('organization_id', $organization->id)])
                ->get()
                ->keyBy('id');

            foreach ($memberIds as $memberId) {
                // Validate user is org member
                if (! in_array($memberId, $orgUserIds)) {
                    $validator->errors()->add('existingMemberIds', 'One or more users are not organization members.');

                    return;
                }

                // Skip validation for members already in team (will be filtered on frontend)
                if (in_array($memberId, $teamMemberIds)) {
                    continue;
                }

                // Check if regular member is in another team
                $user = $orgUsers->get($memberId);
                if ($user && ! in_array($user->pivot->role, ['owner', 'co_owner', 'admin'])) {
                    if ($user->teams_count > 0) {
                        $validator->errors()->add(
                            'existingMemberIds',
                            "Member {$user->full_name} is already assigned to another team. Move them first."
                        );

                        return;
                    }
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
            'existingMemberIds.*.uuid' => 'Invalid member ID format.',
            'existingMemberIds.*.exists' => 'One or more members do not exist.',
            'newEmails.*.email' => 'Please enter valid email addresses.',
            'newEmails.*.max' => 'Email addresses cannot exceed 255 characters.',
        ];
    }
}
