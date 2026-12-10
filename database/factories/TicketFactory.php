<?php

namespace Database\Factories;

use App\Models\Ticket;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    /**
     * Ticket aguardando a equipe, com a primeira mensagem do jogador.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_id' => fake()->numberBetween(100000, 999999),
            'category' => 'bug',
            'subject' => fake()->sentence(4),
            'status' => 'open',
            'priority' => 'normal',
            'last_reply_at' => now(),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Ticket $ticket) {
            $ticket->messages()->create(['from_staff' => false, 'author' => 'Jogador', 'body' => fake()->paragraph()]);
        });
    }
}
