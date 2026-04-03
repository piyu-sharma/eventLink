<?php

namespace App\Http\Requests;

use App\Models\KpiUnit;
use Illuminate\Foundation\Http\FormRequest;

class StoreEventRequest extends FormRequest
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
        $user = $this->user();

        return [
            'organization_id' => [
                'required',
                'exists:organizations,id',
                function ($attribute, $value, $fail) use ($user) {
                    if (! $user->organizations()->where('organizations.id', $value)->exists()) {
                        $fail('You are not a member of this organization.');
                    }
                },
            ],
            'name' => ['required', 'string', 'max:255'],
            'language' => ['nullable', 'string', 'in:en,th'],
            'description' => ['nullable', 'string'],
            'involvement_types' => ['nullable', 'array'],
            'involvement_types.*' => ['string', 'in:visitors,external_teams,sponsors,speakers,in_house_crew,external_crew'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'venue_type' => ['nullable', 'string', 'in:formal_professional,creative_casual,performance_entertainment,outdoor_unique,commercial_expos,social_lifestyle'],
            'capacity' => ['nullable', 'integer', 'min:1'],
            'location_details' => ['nullable', 'string', 'max:500'],
            'location' => ['nullable', 'array'],
            'location.latitude' => ['required_with:location', 'nullable', 'numeric', 'between:-90,90'],
            'location.longitude' => ['required_with:location', 'nullable', 'numeric', 'between:-180,180'],
            'location.address' => ['nullable', 'string', 'max:500'],
            'measures' => ['nullable', 'array', 'max:4'],
            'measures.*.target_value' => ['required', 'numeric', 'gt:0'],
            'measures.*.kpi_id' => ['required', 'exists:kpis,id'],
            'measures.*.kpi_unit_id' => [
                'required',
                'exists:kpi_units,id',
                function ($attribute, $value, $fail) {
                    $index = explode('.', $attribute)[1];
                    $kpiId = $this->input("measures.{$index}.kpi_id");

                    if ($kpiId && $value && ! KpiUnit::where('id', $value)->where('kpi_id', $kpiId)->exists()) {
                        $fail('The selected unit does not belong to the selected category.');
                    }
                },
            ],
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
            'name.required' => 'Please enter an event name.',
            'organization_id.required' => 'Please select an organization.',
            'start_date.required' => 'Please select a start date.',
            'end_date.required' => 'Please select an end date.',
            'end_date.after_or_equal' => 'End date must be on or after the start date.',
            'measures.max' => 'You can add a maximum of 4 success metrics.',
            'measures.*.target_value.required' => 'Each metric needs a target value.',
            'measures.*.kpi_id.required' => 'Each metric needs a category.',
            'measures.*.kpi_unit_id.required' => 'Each metric needs a unit.',
            'measures.*.kpi_unit_id.exists' => 'The selected unit is invalid.',
            'measures.*.target_value.gt' => 'Each metric target must be greater than zero.',
        ];
    }
}
