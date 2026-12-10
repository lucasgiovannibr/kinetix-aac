<?php

namespace Tests\Feature;

use App\Models\Canary\Account;
use App\Models\Poll;
use App\Models\PollVote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PollVotingTest extends TestCase
{
    use RefreshDatabase;

    private int $accounts = 0;

    private function voter(array $attributes = []): Account
    {
        $name = 'voter'.(++$this->accounts);
        $account = Account::create(['name' => $name, 'email' => "{$name}@example.com", 'password' => sha1('x'), 'creation' => time() - 86400 * 365]);
        if ($attributes) {
            DB::connection('canary')->table('accounts')->where('id', $account->id)->update($attributes);
            $account->refresh();
        }

        return $account;
    }

    /** @return list<int> ids das opções, na ordem */
    private function optionIds(Poll $poll): array
    {
        return $poll->options->pluck('id')->all();
    }

    public function test_multiple_choice_respects_the_limit_and_shows_percent_of_accounts(): void
    {
        $poll = Poll::factory()->withOptions(['Arena', 'Raid', 'Quest'])->create(['type' => 'multiple', 'max_choices' => 2, 'results_visibility' => 'always']);
        [$arena, $raid, $quest] = $this->optionIds($poll);

        $this->actingAs($this->voter())->post("/polls/{$poll->id}", ['options' => [$arena, $raid, $quest]])
            ->assertSessionHasErrors(['option' => 'Escolha no máximo 2 opções.']);
        $this->post("/polls/{$poll->id}", ['options' => [$arena, $raid]])->assertSessionHasNoErrors();
        $this->actingAs($this->voter())->post("/polls/{$poll->id}", ['options' => [$arena]])->assertSessionHasNoErrors();

        $this->assertSame(2, $poll->voterCount());
        $this->get("/polls/{$poll->id}")->assertOk()->assertSee('2 votos')->assertSee('2 (100,0%)')->assertSee('1 (50,0%)');
    }

    public function test_ranked_poll_needs_a_full_ranking_and_elects_by_elimination(): void
    {
        $poll = Poll::factory()->withOptions(['Deserto', 'Gelo', 'Vulcão'])->create(['type' => 'ranked', 'results_visibility' => 'always']);
        [$desert, $ice, $volcano] = $this->optionIds($poll);

        $this->actingAs($this->voter())->post("/polls/{$poll->id}", ['ranking' => [$desert, $ice]])
            ->assertSessionHasErrors(['option' => 'Ordene todas as opções.']);

        // 1ª rodada: Deserto 2, Gelo 2, Vulcão 1 (ninguém passa de 50%). Sai Vulcão, cujo voto vai para Gelo: 3 a 2.
        foreach ([[$desert, $ice, $volcano], [$desert, $volcano, $ice], [$ice, $desert, $volcano], [$ice, $volcano, $desert], [$volcano, $ice, $desert]] as $ranking) {
            $this->actingAs($this->voter())->post("/polls/{$poll->id}", ['ranking' => $ranking])->assertSessionHasNoErrors();
        }

        $result = $poll->rankedResult();
        $this->assertSame([$ice], $result['winners']);
        $this->assertCount(2, $result['rounds']);
        $this->assertSame([$volcano], $result['rounds'][0]['eliminated']);
        $this->get("/polls/{$poll->id}")->assertSee('está na frente depois de 2 rodadas')->assertSee('saiu Vulcão');
        $poll->update(['ends_at' => now()->subMinute()]);
        $this->get("/polls/{$poll->id}")->assertSee('venceu na 2ª rodada');
    }

    public function test_vote_can_be_changed_only_when_the_poll_allows_it(): void
    {
        $fixed = Poll::factory()->withOptions(['Sim', 'Não'])->create();
        $flexible = Poll::factory()->withOptions(['Sim', 'Não'])->create(['allow_vote_change' => true]);
        $this->actingAs($this->voter());

        $this->post("/polls/{$fixed->id}", ['option' => $this->optionIds($fixed)[0]])->assertSessionHasNoErrors();
        $this->post("/polls/{$fixed->id}", ['option' => $this->optionIds($fixed)[1]])->assertSessionHasErrors(['option' => 'Sua conta já votou nesta enquete.']);

        $this->post("/polls/{$flexible->id}", ['option' => $this->optionIds($flexible)[0]])->assertSessionHasNoErrors();
        $this->get("/polls/{$flexible->id}")->assertSee('Trocar voto');
        $this->post("/polls/{$flexible->id}", ['option' => $this->optionIds($flexible)[1]])->assertSessionHas('status', 'Voto atualizado.');
        $this->assertSame([$this->optionIds($flexible)[1]], PollVote::where('poll_id', $flexible->id)->pluck('poll_option_id')->all());
    }

    public function test_results_can_stay_hidden_until_the_poll_ends(): void
    {
        $poll = Poll::factory()->withOptions(['Manter', 'Mudar'])->create(['results_visibility' => 'after_close']);
        $this->actingAs($this->voter())->post("/polls/{$poll->id}", ['option' => $this->optionIds($poll)[0]]);

        $this->get("/polls/{$poll->id}")->assertSee('O resultado aparece quando a enquete terminar.')->assertDontSee('1 (100,0%)');

        $poll->update(['ends_at' => now()->subMinute()]);
        $this->get("/polls/{$poll->id}")->assertSee('1 (100,0%)');
    }

    public function test_vip_and_account_age_rules_block_voting(): void
    {
        $poll = Poll::factory()->withOptions(['Sim', 'Não'])->create(['vip_only' => true, 'min_account_days' => 30]);
        $option = $this->optionIds($poll)[0];

        $this->actingAs($this->voter(['premdays' => 0]))->post("/polls/{$poll->id}", ['option' => $option])
            ->assertSessionHasErrors(['option' => 'Só contas VIP podem votar nesta enquete.']);
        $this->actingAs($this->voter(['premdays' => 10, 'creation' => time() - 86400 * 5]))->post("/polls/{$poll->id}", ['option' => $option])
            ->assertSessionHasErrors(['option' => 'A conta precisa ter pelo menos 30 dias para votar nesta enquete.']);
        $this->actingAs($this->voter(['premdays' => 10]))->post("/polls/{$poll->id}", ['option' => $option])->assertSessionHasNoErrors();
    }
}
