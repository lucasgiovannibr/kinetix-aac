<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\Canary\Account;
use App\Models\News;
use App\Models\StaffAuditLog;
use App\Models\StaffMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminNewsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['ot.admin.require_two_factor' => false, 'ot.client.canary_config' => null]);
    }

    private function staff(StaffRole $role = StaffRole::CommunityManager): Account
    {
        $account = Account::create(['name' => 'staffer', 'email' => 'staffer@example.com', 'password' => sha1('x'), 'creation' => time()]);
        StaffMember::create(['account_id' => $account->id, 'role' => $role]);

        return $account;
    }

    /** @return array<string, string> */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'type' => 'article', 'category' => 'events', 'title' => 'Nova Season Chegou', 'slug' => '',
            'summary' => 'Resumo da season.', 'body' => 'Primeiro parágrafo.', 'status' => 'published',
            'published_at' => '', 'expires_at' => '',
        ], $overrides);
    }

    public function test_role_without_news_permission_is_forbidden(): void
    {
        $news = News::factory()->create();
        $this->actingAs($this->staff(StaffRole::GameMaster));

        $this->get('/admin/news')->assertForbidden();
        $this->post('/admin/news', $this->payload())->assertForbidden();
        $this->delete("/admin/news/{$news->id}")->assertForbidden();
        $this->assertDatabaseHas('news', ['id' => $news->id]);
    }

    public function test_list_filters_by_type_and_status(): void
    {
        News::factory()->create(['title' => 'Artigo Publicado']);
        News::factory()->draft()->create(['title' => 'Artigo Rascunho']);
        News::factory()->ticker()->create(['title' => 'Aviso Rapido']);
        News::factory()->create(['title' => 'Artigo Futuro', 'published_at' => now()->addDays(2)]);
        $this->actingAs($this->staff());

        $this->get('/admin/news')->assertOk()->assertSee('Artigo Publicado')->assertSee('Aviso Rapido')->assertSee('Rascunho')->assertSee('Agendada');
        $this->get('/admin/news?status=draft')->assertOk()->assertSee('Artigo Rascunho')->assertDontSee('Artigo Publicado');
        $this->get('/admin/news?status=scheduled')->assertOk()->assertSee('Artigo Futuro')->assertDontSee('Artigo Rascunho');
        $this->get('/admin/news?type=ticker')->assertOk()->assertSee('Aviso Rapido')->assertDontSee('Artigo Publicado')
            ->assertSee('Nova atualização');
    }

    public function test_compendium_tab_and_summary_search(): void
    {
        News::factory()->create(['title' => 'No Compendium', 'compendium' => 'SUPPORT']);
        News::factory()->ticker()->create(['title' => 'Aviso de reinício', 'summary' => 'Servidor reinicia às 6h.']);
        $this->actingAs($this->staff());

        $this->get('/admin/news?type=compendium')->assertOk()->assertSee('No Compendium')->assertDontSee('Aviso de reinício');
        $this->get('/admin/news?search=reinicia')->assertOk()->assertSee('Aviso de reinício')->assertDontSee('No Compendium');
        $this->get('/admin/news/create?type=hint')->assertOk()->assertSee('value="hint" class="sr-only" checked', false);
    }

    public function test_create_publishes_now_generates_slug_and_audits(): void
    {
        Carbon::setTestNow('2026-12-10 12:00:00');
        $staff = $this->staff();

        $this->actingAs($staff)->post('/admin/news', $this->payload())
            ->assertRedirect()->assertSessionHas('status', 'Notícia criada.');

        $news = News::sole();
        $this->assertSame('nova-season-chegou', $news->slug);
        $this->assertSame('events', $news->category);
        $this->assertTrue($news->published_at->equalTo(now()));
        $this->assertDatabaseHas('staff_audit_logs', ['action' => 'news.create', 'account_id' => $staff->id, 'target_id' => $news->id]);
        $this->get('/news/nova-season-chegou')->assertOk()->assertSee('Primeiro parágrafo.');
    }

    public function test_draft_is_hidden_from_the_site_but_has_a_preview(): void
    {
        $this->actingAs($this->staff())->post('/admin/news', $this->payload(['status' => 'draft', 'published_at' => '2026-01-01T10:00']));

        $news = News::sole();
        $this->assertNull($news->published_at);
        $this->get('/news/nova-season-chegou')->assertNotFound();
        $this->get("/admin/news/{$news->id}/preview")->assertOk()->assertSee('Primeiro parágrafo.');
    }

    public function test_validation_requires_body_for_articles_and_summary_for_tickers(): void
    {
        $this->actingAs($this->staff());

        $this->post('/admin/news', $this->payload(['body' => '']))
            ->assertSessionHasErrors(['body' => 'Escreva o texto da notícia.']);
        $this->post('/admin/news', $this->payload(['type' => 'ticker', 'summary' => '', 'body' => '']))
            ->assertSessionHasErrors(['summary' => 'Escreva o resumo: é o texto que aparece na lista.']);
        $this->post('/admin/news', $this->payload(['type' => 'ticker', 'body' => '']))->assertSessionHasNoErrors();
    }

    public function test_slug_must_be_unique_except_for_the_news_itself(): void
    {
        $existing = News::factory()->create(['slug' => 'nova-season-chegou']);
        $this->actingAs($this->staff());

        $this->post('/admin/news', $this->payload())
            ->assertSessionHasErrors(['slug' => 'Já existe uma notícia com esse endereço. Escolha outro.']);
        $this->put("/admin/news/{$existing->id}", $this->payload(['slug' => 'nova-season-chegou']))->assertSessionHasNoErrors();
    }

    public function test_update_records_changed_fields(): void
    {
        $news = News::factory()->create(['title' => 'Antigo', 'slug' => 'antigo', 'category' => 'events', 'summary' => 'Resumo da season.', 'body' => 'Primeiro parágrafo.']);
        $this->actingAs($this->staff());

        $this->put("/admin/news/{$news->id}", $this->payload(['title' => 'Novo Título', 'slug' => 'antigo', 'published_at' => $news->published_at->format('Y-m-d\TH:i:s')]))
            ->assertRedirect(route('admin.news.edit', $news));

        $this->assertSame('Novo Título', $news->fresh()->title);
        $log = StaffAuditLog::where('action', 'news.update')->sole();
        $this->assertSame(['title'], $log->data['changed']);
    }

    public function test_compendium_group_sets_the_category_of_the_news_inside_it(): void
    {
        $guide = News::factory()->create(['compendium' => 'PLAYER GUIDE']);
        $outside = News::factory()->create();

        $this->actingAs($this->staff())
            ->post(route('admin.news.store'), $this->payload(['compendium' => 'SUPPORT', 'compendium_parent_id' => $guide->id]))
            ->assertSessionHasNoErrors();
        $chapter = News::latest('id')->first();
        $this->assertSame([$guide->id, 'PLAYER GUIDE'], [$chapter->compendium_parent_id, $chapter->compendium]);

        $this->post(route('admin.news.store'), $this->payload(['title' => 'Outra', 'compendium' => 'SUPPORT', 'compendium_parent_id' => $outside->id]))
            ->assertSessionHasErrors('compendium_parent_id');

        $guide->update(['compendium' => 'USEFUL INFO']);
        $this->assertSame('USEFUL INFO', $chapter->fresh()->compendium);
    }

    public function test_hint_needs_no_category_and_saves_its_image(): void
    {
        $this->actingAs($this->staff());
        $hint = ['type' => 'hint', 'title' => 'Montaria', 'summary' => 'Use a sela.', 'status' => 'published'];

        $this->post(route('admin.news.store'), $hint + ['image' => 'montaria.png'])->assertSessionHasErrors('image');
        $this->post(route('admin.news.store'), $hint + ['image' => '/images/hints/montaria.png'])->assertSessionHasNoErrors();

        $this->assertSame('/images/hints/montaria.png', News::sole()->image);
    }

    public function test_delete_removes_and_audits(): void
    {
        $news = News::factory()->create(['title' => 'Vai Sumir']);
        $this->actingAs($this->staff());

        $this->delete("/admin/news/{$news->id}")->assertRedirect(route('admin.news'));

        $this->assertModelMissing($news);
        $this->assertDatabaseHas('staff_audit_logs', ['action' => 'news.delete', 'target_label' => 'Vai Sumir']);
    }
}
