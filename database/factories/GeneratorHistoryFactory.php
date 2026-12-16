<?php

namespace Database\Factories;

use App\Models\GeneratorHistory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GeneratorHistory>
 */
class GeneratorHistoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'generator' => 'iban',
            'generator_name' => 'IBAN number',
            'settings' => ['Country' => 'Netherlands (NL)'],
            'data' => ['IBAN' => fake()->iban('NL')],
        ];
    }
}
