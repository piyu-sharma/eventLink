<?php

namespace App\Http\Requests;

use App\Models\OrganizerQuestion;
use App\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class CreateCheckoutSessionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Get event_id from first ticket to check required questions
        if (! empty($this->items) && isset($this->items[0]['ticket_id'])) {
            $ticket = Ticket::find($this->items[0]['ticket_id']);
            if ($ticket) {
                $this->merge(['event_id' => $ticket->event_id]);
            }
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.ticket_id' => ['required', 'integer', 'exists:tickets,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10'],
            'organizer_responses' => ['required', 'array'],
            'organizer_responses.*' => ['required'],
        ];
    }

    /**
     * Get custom error messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.required' => 'Please select at least one ticket.',
            'items.min' => 'Please select at least one ticket.',
            'items.*.ticket_id.required' => 'Please select a ticket.',
            'items.*.ticket_id.exists' => 'The selected ticket is invalid.',
            'items.*.quantity.required' => 'Please specify the quantity.',
            'items.*.quantity.min' => 'Quantity must be at least 1.',
            'items.*.quantity.max' => 'Maximum quantity is 10 tickets per type.',
            'organizer_responses.required' => 'Please answer all organizer questions.',
            'organizer_responses.*.required' => 'This field is required.',
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            // Validate organizer questions
            if ($this->has('event_id')) {
                // Get all valid question IDs for this event
                $validQuestionIds = OrganizerQuestion::where('event_id', $this->event_id)
                    ->where('active', true)
                    ->pluck('id')
                    ->toArray();

                $requiredQuestionIds = OrganizerQuestion::where('event_id', $this->event_id)
                    ->where('required', true)
                    ->where('active', true)
                    ->pluck('id')
                    ->toArray();

                $providedResponses = array_keys($this->organizer_responses ?? []);

                // Validate that all provided question IDs belong to this event
                foreach ($providedResponses as $questionId) {
                    if (! in_array((int) $questionId, $validQuestionIds, true)) {
                        $validator->errors()->add(
                            'organizer_responses',
                            'Invalid question ID provided.'
                        );
                        break;
                    }
                }

                // Validate all required questions are answered
                foreach ($requiredQuestionIds as $questionId) {
                    if (! in_array($questionId, $providedResponses)) {
                        $validator->errors()->add(
                            "organizer_responses.{$questionId}",
                            'This question is required.'
                        );
                    }
                }
            }

            // Validate ticket purchase limits
            if ($this->has('items') && Auth::check()) {
                $userId = Auth::id();

                foreach ($this->items as $index => $item) {
                    $ticket = Ticket::find($item['ticket_id']);
                    if (! $ticket) {
                        continue;
                    }

                    $requestedQuantity = $item['quantity'];

                    // Check if ticket is available
                    if (! $ticket->isAvailable()) {
                        $validator->errors()->add(
                            "items.{$index}.ticket_id",
                            'This ticket is no longer available.'
                        );

                        continue;
                    }

                    // Check if user can purchase this quantity
                    if (! $ticket->canUserPurchase($userId, $requestedQuantity)) {
                        $currentUserQuantity = $ticket->getUserPurchasedQuantity($userId);
                        $maxPerUser = $ticket->max_per_user;
                        $remainingQuantity = $ticket->getRemainingQuantity();

                        if ($maxPerUser !== null && $currentUserQuantity + $requestedQuantity > $maxPerUser) {
                            if ($currentUserQuantity >= $maxPerUser) {
                                $validator->errors()->add(
                                    "items.{$index}.quantity",
                                    'You have already purchased the maximum allowed tickets for this type.'
                                );
                            } else {
                                $allowedQuantity = $maxPerUser - $currentUserQuantity;
                                $validator->errors()->add(
                                    "items.{$index}.quantity",
                                    "You can only purchase {$allowedQuantity} more ticket(s) of this type."
                                );
                            }
                        } elseif ($remainingQuantity !== null && $requestedQuantity > $remainingQuantity) {
                            $validator->errors()->add(
                                "items.{$index}.quantity",
                                "Only {$remainingQuantity} ticket(s) remaining for this type."
                            );
                        }
                    }
                }
            }
        });
    }
}
