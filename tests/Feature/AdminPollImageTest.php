<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\Canary\Account;
use App\Models\Poll;
use App\Models\StaffMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminPollImageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['ot.admin.require_two_factor' => false, 'ot.client.canary_config' => null]);
        Storage::fake('local');
        $account = Account::create(['name' => 'staffer', 'email' => 'staffer@example.com', 'password' => sha1('x'), 'creation' => time()]);
        StaffMember::create(['account_id' => $account->id, 'role' => StaffRole::CommunityManager]);
        $this->actingAs($account);
    }

    /** @return array<string, mixed> */
    private function payload(array $options): array
    {
        return [
            'title' => 'Próxima arena', 'description' => '', 'options' => $options, 'starts_at' => '', 'ends_at' => now()->addDays(7)->format('Y-m-d\TH:i'),
            'min_level' => '0', 'type' => 'single', 'results_visibility' => 'after_vote',
        ];
    }

    public function test_option_image_is_resized_kept_on_edit_and_removed_on_request(): void
    {
        $this->post('/admin/polls', $this->payload([
            ['text' => 'Deserto', 'description' => 'Areia e calor', 'image' => UploadedFile::fake()->image('deserto.png', 1600, 800)],
            ['text' => 'Gelo'],
        ]))->assertSessionHasNoErrors();

        $poll = Poll::with('options')->firstOrFail();
        [$desert, $ice] = $poll->options;
        $this->assertSame('Areia e calor', $desert->description);
        Storage::disk('local')->assertExists($desert->image_path);
        [$width, $height] = getimagesizefromstring(Storage::disk('local')->get($desert->image_path));
        $this->assertSame([800, 400], [$width, $height]);

        $this->get($desert->imageUrl())->assertOk();
        $this->get("/polls/{$poll->id}")->assertSee('rt-poll-card', false)->assertSee('alt="Deserto"', false);

        // Editar mantendo a imagem (image_from) reaproveita o mesmo arquivo.
        $this->put("/admin/polls/{$poll->id}", $this->payload([
            ['text' => 'Gelo'], ['text' => 'Deserto', 'image_from' => $desert->id],
        ]))->assertSessionHasNoErrors();
        $this->assertSame([null, $desert->image_path], $poll->fresh()->options->pluck('image_path')->all());

        // Tirar a imagem apaga o arquivo.
        $kept = $poll->fresh()->options[1];
        $this->put("/admin/polls/{$poll->id}", $this->payload([
            ['text' => 'Gelo'], ['text' => 'Deserto', 'image_from' => $kept->id, 'remove_image' => '1'],
        ]))->assertSessionHasNoErrors();
        $this->assertNull($poll->fresh()->options[1]->image_path);
        Storage::disk('local')->assertMissing($desert->image_path);
    }

    public function test_duplicating_copies_images_and_deleting_removes_them(): void
    {
        $this->post('/admin/polls', $this->payload([
            ['text' => 'A', 'image' => UploadedFile::fake()->image('a.jpg', 300, 300)], ['text' => 'B'],
        ]));
        $source = Poll::with('options')->firstOrFail();
        $original = $source->options[0];

        $this->get("/admin/polls/create?from={$source->id}")->assertOk()->assertSee('value="'.$original->id.'"', false);
        $this->post('/admin/polls', $this->payload([['text' => 'A', 'image_from' => $original->id], ['text' => 'B']]))->assertSessionHasNoErrors();
        $copy = Poll::with('options')->latest('id')->firstOrFail()->options[0];
        $this->assertNotSame($original->image_path, $copy->image_path);
        Storage::disk('local')->assertExists($copy->image_path);

        $this->delete("/admin/polls/{$source->id}");
        Storage::disk('local')->assertMissing($original->image_path);
        Storage::disk('local')->assertExists($copy->image_path);
    }

    public function test_image_needs_option_text_and_must_be_an_image(): void
    {
        $this->post('/admin/polls', $this->payload([
            ['text' => '', 'image' => UploadedFile::fake()->image('a.png')], ['text' => 'A'], ['text' => 'B'],
        ]))->assertSessionHasErrors(['options' => 'Toda opção com imagem ou descrição precisa de um texto.']);

        $this->post('/admin/polls', $this->payload([
            ['text' => 'A', 'image' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')], ['text' => 'B'],
        ]))->assertSessionHasErrors('options.0.image');
        $this->assertDatabaseCount('polls', 0);
    }
}
