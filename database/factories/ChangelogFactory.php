<?php

namespace Database\Factories;

use App\Models\Changelog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Changelog>
 */
class ChangelogFactory extends Factory
{
    /**
     * Versão do servidor publicada ontem, com três alterações.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => 'server',
            'version' => 'v'.fake()->unique()->numerify('#.##'),
            'entries' => implode("\n", [fake()->sentence(), fake()->sentence(), fake()->sentence()]),
            'published_at' => now()->subDay(),
        ];
    }

    public function client(): static
    {
        return $this->state(['type' => 'client']);
    }

    /** Rascunho: sem data de publicação. */
    public function draft(): static
    {
        return $this->state(['published_at' => null]);
    }
}
