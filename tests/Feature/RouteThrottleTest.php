<?php

namespace Tests\Feature;

use App\Models\Canary\Account;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;
use Tests\TestCase;

class RouteThrottleTest extends TestCase
{
    use RefreshDatabase;

    private function makeAccount(): Account
    {
        return Account::create([
            'name' => 'tester',
            'email' => 'tester@example.com',
            'password' => sha1('segredo123'),
            'creation' => time(),
        ]);
    }

    public function test_site_login_still_works_after_the_client_login_limit_is_spent(): void
    {
        $this->freezeTime();
        $this->makeAccount();
        for ($i = 0; $i < 60; $i++) {
            $this->postJson('/api/login', ['type' => 'whatever'])->assertOk();
        }
        $this->postJson('/api/login', ['type' => 'whatever'])->assertTooManyRequests();

        $response = $this->post('/login', ['login' => 'tester', 'password' => 'segredo123']);

        $response->assertRedirect('/account');
        $this->assertAuthenticated();
    }

    public function test_site_login_is_blocked_with_429_after_eight_attempts(): void
    {
        $this->freezeTime();
        $this->makeAccount();
        for ($i = 0; $i < 8; $i++) {
            $this->post('/login', ['login' => 'tester', 'password' => 'errada'])->assertSessionHasErrors('login');
        }

        $response = $this->post('/login', ['login' => 'tester', 'password' => 'segredo123']);

        $response->assertTooManyRequests();
        $this->assertGuest();
    }

    public function test_client_login_paths_share_one_limit(): void
    {
        $this->freezeTime();
        for ($i = 0; $i < 60; $i++) {
            $this->postJson('/api/login', ['type' => 'whatever'])->assertOk();
        }

        $this->postJson('/login.php', ['type' => 'whatever'])->assertTooManyRequests();
    }

    public function test_account_password_guesses_share_one_limit_across_pages(): void
    {
        $this->freezeTime();
        $this->actingAs($this->makeAccount());
        for ($i = 0; $i < 6; $i++) {
            $this->post('/account/password', [
                'current_password' => 'errada',
                'password' => 'senhanova1',
                'password_confirmation' => 'senhanova1',
            ])->assertSessionHasErrors('current_password');
        }

        $response = $this->post('/account/email', ['email' => 'novo@example.com', 'password' => 'segredo123']);

        $response->assertTooManyRequests();
        $this->assertDatabaseHas('accounts', ['name' => 'tester', 'email' => 'tester@example.com'], 'canary');
    }

    public function test_every_throttled_route_names_its_counter(): void
    {
        $unnamed = collect(RouteFacade::getRoutes()->getRoutes())
            ->filter(fn (Route $route) => collect($route->gatherMiddleware())
                ->contains(fn ($middleware) => is_string($middleware) && preg_match('/^throttle:\d+(,\d+)?$/', $middleware)))
            ->map(fn (Route $route) => $route->uri())
            ->values()
            ->all();

        $this->assertSame([], $unnamed);
    }
}
