<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBasicOnboardingRequest extends FormRequest
{
    /**
     * Allowed contact channel platforms.
     */
    private const ALLOWED_PLATFORMS = ['Facebook', 'Linkedin', 'X (Twitter)', 'YouTube', 'Email', 'Phone'];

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
            'full_name' => ['required', 'string', 'max:255'],
            'nick_name' => ['nullable', 'string', 'max:255'],
            'id_name' => ['required', 'string', 'max:255', 'regex:/^[a-zA-Z0-9_]+$/', Rule::unique('users', 'display_name')->ignore($this->user()->id)],
            'contact_channels' => ['required', 'array', 'min:1'],
            'contact_channels.*.type' => ['required', 'string', Rule::in(self::ALLOWED_PLATFORMS)],
            'contact_channels.*.value' => ['required', 'string', 'max:500'],
            'data_consent' => ['required', 'accepted'],
            'marketing_consent' => ['boolean'],
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator(\Illuminate\Validation\Validator $validator): void
    {
        $validator->after(function ($validator) {
            $channels = $this->input('contact_channels', []);

            foreach ($channels as $index => $channel) {
                $type = $channel['type'] ?? '';
                $value = $channel['value'] ?? '';

                if (! $this->isValidContactValue($type, $value)) {
                    $validator->errors()->add(
                        "contact_channels.{$index}.value",
                        $this->getValidationMessageForType($type)
                    );
                }
            }
        });
    }

    /**
     * Validate contact value based on its type.
     */
    private function isValidContactValue(string $type, string $value): bool
    {
        return match ($type) {
            'Email' => $this->isValidEmail($value),
            'Phone' => $this->isValidPhone($value),
            'Facebook', 'Linkedin', 'X (Twitter)', 'YouTube' => $this->isValidSocialUrl($type, $value),
            default => false,
        };
    }

    /**
     * Validate email address.
     */
    private function isValidEmail(string $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Validate phone number (allows digits, spaces, dashes, plus, parentheses).
     */
    private function isValidPhone(string $value): bool
    {
        // Must contain at least some digits and only allowed characters
        return preg_match('/^[\d\s\-\+\(\)]+$/', $value) && preg_match('/\d{6,}/', preg_replace('/\D/', '', $value));
    }

    /**
     * Validate social media URL - ensures safe scheme and correct domain.
     */
    private function isValidSocialUrl(string $type, string $value): bool
    {
        // Block dangerous URL schemes (XSS prevention)
        $dangerousSchemes = ['javascript:', 'data:', 'vbscript:', 'file:', 'blob:'];
        $lowerValue = strtolower($value);

        foreach ($dangerousSchemes as $scheme) {
            if (str_starts_with($lowerValue, $scheme)) {
                return false;
            }
        }

        // Add https:// if no scheme present for URL parsing
        $urlToCheck = $value;
        if (! preg_match('/^https?:\/\//i', $value)) {
            $urlToCheck = 'https://'.$value;
        }

        // Parse and validate URL structure
        $parsed = parse_url($urlToCheck);
        if ($parsed === false || ! isset($parsed['host'])) {
            return false;
        }

        // Only allow http/https schemes
        $scheme = $parsed['scheme'] ?? '';
        if (! in_array(strtolower($scheme), ['http', 'https'])) {
            return false;
        }

        // Validate domain matches expected platform
        $host = strtolower($parsed['host']);

        return match ($type) {
            'Facebook' => str_contains($host, 'facebook.com') || str_contains($host, 'fb.com'),
            'Linkedin' => str_contains($host, 'linkedin.com'),
            'X (Twitter)' => str_contains($host, 'x.com') || str_contains($host, 'twitter.com'),
            'YouTube' => str_contains($host, 'youtube.com') || str_contains($host, 'youtu.be'),
            default => false,
        };
    }

    /**
     * Get validation error message for a contact type.
     */
    private function getValidationMessageForType(string $type): string
    {
        return match ($type) {
            'Email' => 'Please enter a valid email address.',
            'Phone' => 'Please enter a valid phone number with at least 6 digits.',
            'Facebook' => 'Please enter a valid Facebook URL (must contain facebook.com or fb.com).',
            'Linkedin' => 'Please enter a valid LinkedIn URL (must contain linkedin.com).',
            'X (Twitter)' => 'Please enter a valid X/Twitter URL (must contain x.com or twitter.com).',
            'YouTube' => 'Please enter a valid YouTube URL (must contain youtube.com or youtu.be).',
            default => 'Invalid contact value.',
        };
    }

    /**
     * Get custom error messages for validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'full_name.required' => 'Please enter your full name.',
            'id_name.required' => 'Please choose an ID name.',
            'id_name.regex' => 'ID name can only contain letters, numbers, and underscores.',
            'id_name.unique' => 'This ID name is already taken.',
            'contact_channels.required' => 'Please add at least one contact channel.',
            'contact_channels.min' => 'Please add at least one contact channel.',
            'data_consent.required' => 'You must consent to data collection to continue.',
            'data_consent.accepted' => 'You must consent to data collection to continue.',
        ];
    }
}
