<?php

namespace Database\Factories;

use App\Models\Poll;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Poll>
 */
class PollFactory extends Factory
{
    /**
     * Enquete aberta (começou ontem, termina em 6 dias), com duas opções.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'description' => fake()->sentence(),
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays(6),
            'min_level' => 0,
        ];
    }

    /** @param  list<string>  $texts */
    public function withOptions(array $texts = ['Sim', 'Não']): static
    {
        return $this->afterCreating(function (Poll $poll) use ($texts) {
            foreach ($texts as $position => $text) {
                $poll->options()->create(['text' => $text, 'position' => $position]);
            }
        });
    }

    public function closed(): static
    {
        return $this->state(['starts_at' => now()->subDays(8), 'ends_at' => now()->subDay()]);
    }

    public function scheduled(): static
    {
        return $this->state(['starts_at' => now()->addDays(2), 'ends_at' => now()->addDays(9)]);
    }
}
