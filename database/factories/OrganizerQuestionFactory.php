<?php

namespace Database\Factories;

use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\OrganizerQuestion>
 */
class OrganizerQuestionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $fieldType = fake()->randomElement(['text', 'textarea', 'radio', 'checkbox', 'select', 'rating', 'button_group']);

        $fieldOptions = match ($fieldType) {
            'radio', 'checkbox', 'select', 'button_group' => [
                fake()->word(),
                fake()->word(),
                fake()->word(),
            ],
            'rating' => ['max' => 10],
            default => null,
        };

        return [
            'event_id' => Event::factory(),
            'question_text_en' => fake()->sentence().'?',
            'question_text_th' => fake()->optional()->sentence().'?',
            'field_type' => $fieldType,
            'field_options' => $fieldOptions,
            'validation_rules' => ['max' => 255],
            'sequence' => fake()->numberBetween(1, 10),
            'is_required' => fake()->boolean(80),
            'is_active' => true,
        ];
    }

    public function required(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_required' => true,
        ]);
    }

    public function optional(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_required' => false,
        ]);
    }
}
