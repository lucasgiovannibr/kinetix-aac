<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\Canary\Account;
use App\Models\Poll;
use App\Models\PollVote;
use App\Models\StaffMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PollEngagementTest extends TestCase
{
    use RefreshDatabase;

    private int $accounts = 0;

    protected function setUp(): void
    {
        parent::setUp();

        config(['ot.admin.require_two_factor' => false, 'ot.client.canary_config' => null]);
    }

    private function voter(int $level = 100, int $vocation = 1): Account
    {
        $name = 'voter'.(++$this->accounts);
        $account = Account::create(['name' => $name, 'email' => "{$name}@example.com", 'password' => sha1('x'), 'creation' => time() - 86400 * 365]);
        DB::connection('canary')->table('players')->insert([
            'name' => "Char {$name}", 'account_id' => $account->id, 'level' => $level, 'vocation' => $vocation, 'sex' => 1, 'deletion' => 0, 'conditions' => '',
        ]);

        return $account;
    }

    private function coins(Account $account): int
    {
        return (int) DB::connection('canary')->table('accounts')->where('id', $account->id)->value('coins');
    }

    public function test_reward_is_paid_once_on_the_first_vote(): void
    {
        $poll = Poll::factory()->withOptions(['Sim', 'Não'])->create(['reward_coins' => 25, 'allow_vote_change' => true]);
        [$yes, $no] = $poll->options->pluck('id');
        $account = $this->voter();
        $this->actingAs($account);

        $this->post("/polls/{$poll->id}", ['option' => $yes])->assertSessionHas('status', 'Voto registrado! Você ganhou 25 coins.');
        $this->post("/polls/{$poll->id}", ['option' => $no])->assertSessionHas('status', 'Voto atualizado.');

        $this->assertSame(25, $this->coins($account));
        $this->assertSame(25, (int) PollVote::where('poll_id', $poll->id)->sum('reward_coins'));
        $this->assertSame(1, DB::connection('canary')->table('coins_transactions')->where('account_id', $account->id)
            ->where('description', "Enquete: {$poll->title}")->where('amount', 25)->count());
        $this->get("/polls/{$poll->id}")->assertSee('25 coins por participar desta enquete');
    }

    public function test_quiz_reveals_the_answer_pays_only_right_answers_and_never_allows_a_change(): void
    {
        $poll = Poll::factory()->create([
            'type' => 'quiz', 'explanation' => 'Ferumbras mora na Citadel.', 'reward_coins' => 10, 'reward_correct_only' => true, 'allow_vote_change' => true,
        ]);
        $right = $poll->options()->create(['text' => 'Citadel', 'position' => 0, 'is_correct' => true]);
        $wrong = $poll->options()->create(['text' => 'Thais', 'position' => 1]);

        $this->get("/polls/{$poll->id}")->assertDontSee('Ferumbras mora na Citadel.');

        $lucky = $this->voter();
        $this->actingAs($lucky)->post("/polls/{$poll->id}", ['option' => $right->id])->assertSessionHasNoErrors();
        $this->get("/polls/{$poll->id}")->assertSee('Você acertou!')->assertSee('Ferumbras mora na Citadel.')->assertDontSee('Trocar voto');
        $this->post("/polls/{$poll->id}", ['option' => $wrong->id])->assertSessionHasErrors(['option' => 'Sua conta já votou nesta enquete.']);

        $unlucky = $this->voter();
        $this->actingAs($unlucky)->post("/polls/{$poll->id}", ['option' => $wrong->id])->assertSessionHas('status', 'Voto registrado. Obrigado por participar!');
        $this->get("/polls/{$poll->id}")->assertSee('Não foi dessa vez.');

        $this->assertSame([10, 0], [$this->coins($lucky), $this->coins($unlucky)]);
    }

    public function test_featured_open_poll_shows_on_the_home_page_and_in_the_client_hints(): void
    {
        $poll = Poll::factory()->withOptions()->create(['title' => 'Nova montaria', 'featured' => true, 'reward_coins' => 5]);
        Poll::factory()->withOptions()->closed()->create(['title' => 'Antiga em destaque', 'featured' => true]);

        $this->get('/news')->assertOk()->assertSee('Enquete em destaque')->assertSee('Nova montaria')->assertDontSee('Antiga em destaque');

        $hints = $this->get('/hints.json')->assertOk()->json();
        $this->assertSame('Enquete: Nova montaria', $hints[0]['title']);
        $this->assertStringContainsString(route('polls.show', $poll), $hints[0]['richText']);
        $this->assertSame($poll->ends_at->getTimestamp(), $hints[0]['displayUntil']);
    }

    public function test_admin_quiz_needs_a_right_answer_and_results_split_by_vocation(): void
    {
        $staff = Account::create(['name' => 'staffer', 'email' => 'staffer@example.com', 'password' => sha1('x'), 'creation' => time()]);
        StaffMember::create(['account_id' => $staff->id, 'role' => StaffRole::CommunityManager]);
        $payload = [
            'title' => 'Onde mora Ferumbras?', 'description' => '', 'options' => [['text' => 'Citadel'], ['text' => 'Thais']],
            'starts_at' => '', 'ends_at' => now()->addDays(3)->format('Y-m-d\TH:i'), 'min_level' => '0',
            'type' => 'quiz', 'results_visibility' => 'after_vote', 'explanation' => 'Na Citadel.',
        ];

        $this->actingAs($staff)->post('/admin/polls', $payload)->assertSessionHasErrors(['correct_option' => 'Marque qual opção é a resposta certa do quiz.']);
        $this->post('/admin/polls', $payload + ['correct_option' => '0'])->assertSessionHasNoErrors();
        $poll = Poll::with('options')->firstOrFail();
        $this->assertSame([true, false], $poll->options->pluck('is_correct')->all());

        foreach ([[1, 0], [5, 0], [4, 1]] as [$vocation, $option]) {
            PollVote::create(['poll_id' => $poll->id, 'poll_option_id' => $poll->options[$option]->id, 'account_id' => $this->voter(150, $vocation)->id]);
        }

        $this->actingAs($staff)->get("/admin/polls/{$poll->id}")->assertOk()
            ->assertSee('66,7%</strong> acertaram', false)->assertSeeInOrder(['Quem votou', 'Sorcerer', 'Knight']);
        $this->get("/admin/polls/{$poll->id}?segment=level")->assertSee('100 a 199');
    }
}
