<?php

namespace Tests\Feature;

use App\Models\Canary\Account;
use App\Support\Loyalty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VipPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_vip_page_shows_benefits_and_loyalty_tables(): void
    {
        config(['ot.client.canary_config' => null]);
        $this->get('/vip')->assertOk()
            ->assertSee('Benefícios VIP')->assertSee('Informações de Loyalty')
            ->assertSee('Scout of Tibia')->assertSee('Enlightened of Tibia')
            ->assertSee('Cada dia de existência da conta concede 1 ponto')
            ->assertDontSee('Seus pontos');
    }

    public function test_loyalty_points_title_and_bonus_follow_canary_rules(): void
    {
        $rules = ['enabled' => true, 'per_creation_day' => 1, 'per_premium_spent' => 0, 'per_premium_purchased' => 2, 'multiplier' => 1.0];
        $acc = (new Account)->forceFill(['creation' => time() - 400 * 86400, 'premdays_purchased' => 30, 'premdays' => 10]);
        $this->assertSame(460, Loyalty::points($acc, $rules));

        $status = Loyalty::status(460, $rules);
        $this->assertSame('Warden of Tibia', $status['title']);
        $this->assertEquals(5, $status['bonus']);
        $this->assertSame('Squire of Tibia', $status['next']['name']);
        $this->assertNull(Loyalty::status(10, $rules)['title']);
    }

    public function test_logged_in_player_sees_own_loyalty(): void
    {
        config(['ot.client.canary_config' => null]);
        $acc = Account::create(['name' => 'leal', 'email' => 'leal@example.com', 'password' => sha1('x'), 'creation' => time() - 120 * 86400]);
        $this->actingAs($acc)->get('/vip')->assertSee('Seus pontos')->assertSee('Sentinel of Tibia')->assertSee('faltam 80 pontos');
    }

    public function test_reads_loyalty_settings_from_config_lua(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'cfg');
        file_put_contents($path, "loyaltyEnabled = true\nloyaltyPointsPerCreationDay = 3 -- comentário\nloyaltyBonusPercentageMultiplier = 0.5\n");
        config(['ot.client.canary_config' => $path]);
        $rules = Loyalty::rules();
        $this->assertSame(3, $rules['per_creation_day']);
        $this->assertSame(0.5, $rules['multiplier']);
        file_put_contents($path, "loyaltyEnabled = false\n");
        $this->get('/vip')->assertDontSee('Informações de Loyalty');
        @unlink($path);
    }
}
