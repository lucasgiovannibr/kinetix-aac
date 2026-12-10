<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class FormExtrasComponentsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        view()->share('errors', new ViewErrorBag);
    }

    public function test_steps_mark_previous_as_done_and_current_step(): void
    {
        $html = Blade::render('<x-steps :steps="[\'Escolher\', \'Revisar\', \'Pagamento\']" :current="2" />');

        $this->assertSame(1, substr_count($html, 'is-done'));
        $this->assertSame(1, substr_count($html, 'aria-current="step"'));
        $this->assertStringContainsString('is-pending', $html);
        $this->assertStringContainsString('(concluída)', $html);

        $failed = Blade::render('<x-steps :steps="[[\'label\' => \'Pagamento\', \'state\' => \'failed\', \'hint\' => \'Pendente\']]" />');
        $this->assertStringContainsString('is-failed', $failed);
        $this->assertStringContainsString('Pendente', $failed);
    }

    public function test_password_field_has_toggle_and_optional_strength_meter(): void
    {
        $password = Blade::render('<x-field name="password" type="password" strength />');
        $text = Blade::render('<x-field name="email" type="email" value="a@b.c" />');

        $this->assertStringContainsString('data-password-toggle', $password);
        $this->assertStringContainsString('aria-controls="password"', $password);
        $this->assertStringContainsString('data-password-meter="password"', $password);
        $this->assertStringNotContainsString('value=', $password);
        $this->assertStringNotContainsString('data-password-meter', Blade::render('<x-field name="password" type="password" />'));
        $this->assertStringNotContainsString('data-password-toggle', $text);
        $this->assertStringContainsString('value="a@b.c"', $text);
    }

    public function test_file_input_passes_limits_and_attributes(): void
    {
        $many = Blade::render('<x-file-input name="attachments[]" :max="3" :max-kb="2048" class="mt-2" required />');
        $one = Blade::render('<x-file-input name="logo" accept="image/png" />');

        $this->assertStringContainsString('data-file-max="3"', $many);
        $this->assertStringContainsString('data-file-max-kb="2048"', $many);
        $this->assertStringContainsString('multiple', $many);
        $this->assertMatchesRegularExpression('/<input type="file"[^>]*required/', $many);
        $this->assertMatchesRegularExpression('/class="mt-2 rt-file"|class="rt-file mt-2"/', $many);
        $this->assertStringContainsString('0/3 arquivos', $many);
        $this->assertStringNotContainsString('multiple', $one);
        $this->assertStringContainsString('accept="image/png"', $one);
        $this->assertStringContainsString('Nenhum arquivo escolhido', $one);
    }

    public function test_timeline_item_shows_detail_date_and_author(): void
    {
        $html = Blade::render('<x-timeline><x-timeline.item title="Advertência" variant="warning" date="2026-01-02 10:00:00" by="Tutor">Spam no chat.</x-timeline.item></x-timeline>');

        $this->assertStringContainsString('rt-timeline-warning', $html);
        $this->assertStringContainsString('Spam no chat.', $html);
        $this->assertStringContainsString('<time', $html);
        $this->assertStringContainsString(' · Tutor', $html);
    }

    public function test_avatar_shows_initial_with_stable_color_or_image(): void
    {
        $first = Blade::render('<x-avatar name="bubble" />');

        $this->assertStringContainsString('>B</span>', $first);
        $this->assertSame($first, Blade::render('<x-avatar name="bubble" />'));
        $this->assertStringContainsString('rt-avatar-gold', Blade::render('<x-avatar name="x" tone="gold" />'));
        $this->assertStringContainsString('<img src="/a.png"', Blade::render('<x-avatar name="x" src="/a.png" />'));
    }
}
