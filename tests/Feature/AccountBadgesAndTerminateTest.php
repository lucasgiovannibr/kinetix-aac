<?php

namespace Tests\Feature;

use App\Models\AccountDeletion;
use App\Models\Canary\Account;
use App\Support\AccountBadges;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AccountBadgesAndTerminateTest extends TestCase
{
    use RefreshDatabase;

    private function account(int $ageDays = 10): Account
    {
        config(['ot.client.canary_config' => null]);

        return Account::create(['name' => 'heroi', 'email' => 'heroi@example.com', 'password' => sha1('segredo123'), 'creation' => time() - $ageDays * 86400]);
    }

    private function player(Account $acc, string $name, int $level, int $voc): int
    {
        return (int) DB::connection('canary')->table('players')->insertGetId(['name' => $name, 'account_id' => $acc->id, 'level' => $level, 'vocation' => $voc, 'deletion' => 0, 'conditions' => '']);
    }

    public function test_badges_follow_canary_rules(): void
    {
        $acc = $this->account(400); // 400 pontos de loyalty: Fledegeling Hero e Loyalist 1
        foreach ([['K', 120, 8], ['P', 130, 7], ['S', 140, 5], ['D', 150, 6]] as [$n, $l, $v]) {
            $this->player($acc, "Hero {$n}", $l, $v);
        }
        $this->assertSame([1, 6, 9, 12], AccountBadges::unlocked($acc));
    }

    public function test_owner_chooses_visible_badges(): void
    {
        $acc = $this->account(400);
        $this->player($acc, 'Hero Solo', 600, 4);
        $this->actingAs($acc)->get('/account/manage')->assertSee('Badges da Conta')->assertSee('Global Player (Grade 1)');
        $this->get('/account/badges')->assertOk()->assertSee('Tournament Champion')->assertSee('Bloqueada');

        $this->post('/account/badges', ['visible' => [1]])->assertRedirect('/account/manage');
        $this->assertSame([1], AccountBadges::visible($acc));
        $this->get('/characters?name=Hero+Solo')->assertSee('Fledegeling Hero')->assertDontSee('Global Player (Grade 1)');
    }

    public function test_account_termination_is_scheduled_cancelled_and_completed(): void
    {
        config(['ot.account_deletion_days' => 30]);
        $acc = $this->account();
        $id = $this->player($acc, 'Vai Sumir', 50, 4);

        $this->actingAs($acc)->get('/account/terminate')->assertOk()->assertSee('Vai Sumir')->assertSee('30 dias');
        $this->post('/account/terminate', ['password' => 'errada', 'confirm' => '1'])->assertSessionHasErrors('password');
        $this->post('/account/terminate', ['password' => 'segredo123'])->assertSessionHasErrors('confirm');
        $this->post('/account/terminate', ['password' => 'segredo123', 'confirm' => '1'])->assertRedirect('/account/terminate');
        $this->get('/account/manage')->assertSee('Exclusão agendada para');

        $this->post('/account/terminate/cancel')->assertRedirect('/account/manage');
        $this->assertSame(0, AccountDeletion::count());

        $this->post('/account/terminate', ['password' => 'segredo123', 'confirm' => '1']);
        AccountDeletion::query()->update(['delete_at' => now()->subMinute()]);
        $this->artisan('ot:delete-characters')->assertSuccessful();

        $row = DB::connection('canary')->table('accounts')->where('id', $acc->id)->first();
        $this->assertSame("deleted{$acc->id}", $row->name);
        $this->assertNotSame(sha1('segredo123'), $row->password);
        $this->assertGreaterThan(0, (int) DB::connection('canary')->table('players')->where('id', $id)->value('deletion'));
        $this->assertSame(0, AccountDeletion::count());
    }
}
