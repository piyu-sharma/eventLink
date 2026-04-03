<?php

use App\Models\Event;
use App\Models\Order;
use App\Models\OrganizerQuestion;
use App\Models\OrganizerQuestionResponse;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\postJson;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create([
        'full_name' => 'Test User',
        'display_name' => 'test',
        'onboarding_completed' => true,
    ]);

    $this->event = Event::factory()->create(['slug' => 'test-event']);
    $this->ticket = Ticket::factory()->create([
        'event_id' => $this->event->id,
        'price' => 100.00,
        'active' => true,
    ]);

    $this->question1 = OrganizerQuestion::factory()->create([
        'event_id' => $this->event->id,
        'question_text_en' => 'What is your name?',
        'field_type' => 'text',
        'required' => true,
        'active' => true,
    ]);

    $this->question2 = OrganizerQuestion::factory()->create([
        'event_id' => $this->event->id,
        'question_text_en' => 'Select your gender',
        'field_type' => 'radio',
        'field_options' => ['Male', 'Female', 'Other'],
        'required' => true,
        'active' => true,
    ]);
});

it('saves organizer question responses when creating a checkout session', function () {
    actingAs($this->user);

    $response = postJson('/checkout/create-session', [
        'items' => [
            ['ticket_id' => $this->ticket->id, 'quantity' => 1],
        ],
        'organizer_responses' => [
            $this->question1->id => 'John Doe',
            $this->question2->id => 'Male',
        ],
    ]);

    $response->assertSuccessful();

    $order = Order::where('user_id', $this->user->id)->first();
    expect($order)->not->toBeNull();

    $responses = OrganizerQuestionResponse::where('order_id', $order->id)->get();
    expect($responses)->toHaveCount(2);

    $response1 = $responses->where('organizer_question_id', $this->question1->id)->first();
    expect($response1->response_value)->toBe('John Doe');

    $response2 = $responses->where('organizer_question_id', $this->question2->id)->first();
    expect($response2->response_value)->toBe('Male');
});

it('handles array responses for checkbox fields', function () {
    $checkboxQuestion = OrganizerQuestion::factory()->create([
        'event_id' => $this->event->id,
        'question_text_en' => 'Select your interests',
        'field_type' => 'checkbox',
        'field_options' => ['Sports', 'Music', 'Art'],
        'required' => true,
        'active' => true,
    ]);

    actingAs($this->user);

    $response = postJson('/checkout/create-session', [
        'items' => [
            ['ticket_id' => $this->ticket->id, 'quantity' => 1],
        ],
        'organizer_responses' => [
            $this->question1->id => 'Jane Doe',
            $this->question2->id => 'Female',
            $checkboxQuestion->id => ['Sports', 'Music'],
        ],
    ]);

    $response->assertSuccessful();

    $order = Order::where('user_id', $this->user->id)->first();
    $checkboxResponse = OrganizerQuestionResponse::where('order_id', $order->id)
        ->where('organizer_question_id', $checkboxQuestion->id)
        ->first();

    expect(json_decode($checkboxResponse->response_value, true))->toBe(['Sports', 'Music']);
});

it('requires organizer responses when checking out', function () {
    actingAs($this->user);

    $response = postJson('/checkout/create-session', [
        'items' => [
            ['ticket_id' => $this->ticket->id, 'quantity' => 1],
        ],
    ]);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors(['organizer_responses']);
});

it('validates that all required questions are answered', function () {
    actingAs($this->user);

    $response = postJson('/checkout/create-session', [
        'items' => [
            ['ticket_id' => $this->ticket->id, 'quantity' => 1],
        ],
        'organizer_responses' => [
            $this->question1->id => 'John Doe',
            // Missing question2
        ],
    ]);

    $response->assertUnprocessable();
});

it('creates order and responses in a consistent state', function () {
    actingAs($this->user);

    postJson('/checkout/create-session', [
        'items' => [
            ['ticket_id' => $this->ticket->id, 'quantity' => 2],
        ],
        'organizer_responses' => [
            $this->question1->id => 'Test User',
            $this->question2->id => 'Other',
        ],
    ]);

    $order = Order::where('user_id', $this->user->id)->first();
    expect($order->items)->toHaveCount(1);
    expect($order->organizerQuestionResponses)->toHaveCount(2);

    foreach ($order->organizerQuestionResponses as $response) {
        expect($response->order_id)->toBe($order->id);
        expect($response->question)->not->toBeNull();
    }
});
