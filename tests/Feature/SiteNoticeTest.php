<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\Canary\Account;
use App\Models\SiteNotice;
use App\Models\StaffAuditLog;
use App\Models\StaffMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteNoticeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['ot.admin.require_two_factor' => false, 'ot.client.canary_config' => null]);
    }

    private function staff(StaffRole $role = StaffRole::CommunityManager, string $name = 'staffer'): Account
    {
        $account = Account::create(['name' => $name, 'email' => "{$name}@example.com", 'password' => sha1('x'), 'creation' => time()]);
        StaffMember::create(['account_id' => $account->id, 'role' => $role]);

        return $account;
    }

    /** @param  array<string, mixed>  $extra */
    private function notice(string $message, array $extra = []): SiteNotice
    {
        return SiteNotice::create($extra + ['message' => $message, 'type' => 'info', 'starts_at' => now()->subHour(), 'dismissible' => true]);
    }

    public function test_staff_publishes_a_notice_that_shows_on_every_page(): void
    {
        $this->actingAs($this->staff());

        $this->post(route('admin.notices.store'), [
            'message' => 'Manutenção hoje às 6h.', 'type' => 'warning', 'link_url' => '/news', 'link_label' => 'Saiba mais', 'dismissible' => '1',
        ])->assertRedirect(route('admin.notices'))->assertSessionHas('status', 'Aviso publicado no topo do site.');
        $this->post(route('admin.notices.store'), [
            'message' => 'Evento de XP amanhã.', 'type' => 'success', 'starts_at' => now()->addDay()->format('Y-m-d\TH:i'), 'dismissible' => '0',
        ])->assertSessionHas('status', 'Aviso agendado. Ele aparece no site no horário de início.');

        $this->get('/news')->assertOk()->assertSee('Manutenção hoje às 6h.')->assertSee('Saiba mais')->assertDontSee('Evento de XP amanhã.');
        $this->get(route('admin.notices'))->assertOk()->assertSee('No ar')->assertSee('Agendado');
        $this->assertSame(2, StaffAuditLog::where('action', 'notice.create')->count());

        $this->travel(2)->days();
        $this->get('/news')->assertSee('Evento de XP amanhã.');
    }

    public function test_rejects_unsafe_links_and_bad_dates(): void
    {
        $this->actingAs($this->staff());

        $this->post(route('admin.notices.store'), ['message' => 'Clique aqui agora', 'type' => 'info', 'link_url' => 'javascript:alert(1)', 'link_label' => 'Ver'])
            ->assertSessionHasErrors('link_url');
        $this->post(route('admin.notices.store'), ['message' => 'Clique aqui agora', 'type' => 'info', 'link_url' => 'https://discord.gg/x'])
            ->assertSessionHasErrors('link_label');
        $this->post(route('admin.notices.store'), ['message' => 'Clique aqui agora', 'type' => 'info',
            'starts_at' => now()->addDay()->format('Y-m-d\TH:i'), 'ends_at' => now()->format('Y-m-d\TH:i')])
            ->assertSessionHasErrors('ends_at');

        $this->assertSame(0, SiteNotice::count());
    }

    public function test_players_can_close_a_notice_until_it_is_edited(): void
    {
        $closable = $this->notice('Pode fechar este aviso');
        $this->notice('Este não fecha', ['type' => 'danger', 'dismissible' => false]);

        $this->withUnencryptedCookie(SiteNotice::DISMISS_COOKIE, $closable->dismissKey().',99-1')->get('/news')
            ->assertDontSee('Pode fechar este aviso')->assertSee('Este não fecha');

        $this->travel(1)->minutes();
        $old = $closable->dismissKey();
        $this->actingAs($this->staff())->put(route('admin.notices.update', $closable), ['message' => 'Pode fechar este aviso (atualizado)', 'type' => 'info', 'dismissible' => '1'])
            ->assertSessionHas('status');
        $this->withUnencryptedCookie(SiteNotice::DISMISS_COOKIE, $old)->get('/news')->assertSee('Pode fechar este aviso (atualizado)');
    }

    public function test_ending_takes_the_notice_down_and_only_news_managers_can(): void
    {
        $notice = $this->notice('Servidor instável');
        $this->get('/news')->assertSee('Servidor instável');

        $this->actingAs($this->staff(StaffRole::Support))->post(route('admin.notices.end', $notice))->assertForbidden();

        $this->actingAs($this->staff(StaffRole::Admin, 'boss'))->post(route('admin.notices.end', $notice))->assertSessionHas('status', 'Aviso encerrado. Ele saiu do site.');

        $this->get('/news')->assertDontSee('Servidor instável');
        $this->get(route('admin.notices'))->assertSee('Encerrados');
    }
}
