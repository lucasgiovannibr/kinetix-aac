<?php

namespace Database\Factories;

use App\Models\News;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<News>
 */
class NewsFactory extends Factory
{
    /**
     * Notícia completa publicada ontem.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => 'article',
            'category' => 'updates',
            'title' => fake()->sentence(4),
            'summary' => fake()->sentence(),
            'body' => fake()->paragraph(),
            'published_at' => now()->subDay(),
        ];
    }

    /** Rascunho: sem data de publicação. */
    public function draft(): static
    {
        return $this->state(['published_at' => null]);
    }

    /** Item curto da lista "Últimas Atualizações". */
    public function ticker(): static
    {
        return $this->state(['type' => 'ticker', 'body' => null]);
    }
}
