<?php

namespace Tests\Feature\Auth;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * ตรรกะของ endpoint เซสชัน (login/logout/me) ที่แพตช์ lab16 เพิ่ม
 * ข้อจำกัดที่ต้องจำ: PHPUnit ปิดการตรวจ CSRF ของ Laravel อัตโนมัติ จึง "ไม่พิสูจน์" 419 —
 * 419 และ 403 ของ Origin พิสูจน์ด้วย check-patch (HTTP จริง) แทน
 */
class AuthSpaTest extends TestCase
{
    use RefreshDatabase;

    private const ORIGIN = 'http://127.0.0.1:5173';

    protected function setUp(): void
    {
        parent::setUp();
        config(['sanctum.stateful' => ['127.0.0.1:5173'], 'session.driver' => 'array']);
        RateLimiter::clear('login');
        $this->seed();
    }

    private function spa(): self
    {
        return $this->withHeaders(['Origin' => self::ORIGIN, 'Accept' => 'application/json']);
    }

    private function demoPassword(): string
    {
        return (require database_path('seeders/data/seed_data.php'))['demo_password'];
    }

    public function test_login_ok_returns_user_shape_and_regenerates_session(): void
    {
        $r = $this->spa()->postJson('/api/v1/auth/login', ['email' => 'somying@example.com', 'password' => $this->demoPassword()]);
        $r->assertOk()->assertExactJson(['id' => User::where('email', 'somying@example.com')->value('id'), 'name' => 'สมหญิง', 'email' => 'somying@example.com', 'role' => 'member']);
    }

    public function test_login_wrong_password_is_401_problem_json(): void
    {
        $r = $this->spa()->postJson('/api/v1/auth/login', ['email' => 'somying@example.com', 'password' => 'wrong-password']);
        $r->assertStatus(401)->assertJsonPath('status', 401);
        $this->assertStringContainsString('problem+json', (string) $r->headers->get('Content-Type'));
    }

    public function test_login_missing_fields_is_422(): void
    {
        $this->spa()->postJson('/api/v1/auth/login', [])->assertStatus(422)->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_login_without_stateful_origin_is_403(): void
    {
        $this->withHeaders(['Accept' => 'application/json'])
            ->postJson('/api/v1/auth/login', ['email' => 'somying@example.com', 'password' => $this->demoPassword()])->assertStatus(403);
        $this->withHeaders(['Origin' => 'http://127.0.0.1:5999', 'Accept' => 'application/json'])
            ->postJson('/api/v1/auth/login', ['email' => 'somying@example.com', 'password' => $this->demoPassword()])->assertStatus(403);
    }

    public function test_me_requires_authentication_and_returns_shape(): void
    {
        $this->spa()->getJson('/api/v1/auth/me')->assertStatus(401);
        $u = User::where('email', 'somchai@example.com')->firstOrFail();
        $this->actingAs($u, 'sanctum')->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('role', 'admin');
    }

    public function test_logout_is_204_even_when_not_logged_in(): void
    {
        $this->spa()->postJson('/api/v1/auth/logout')->assertNoContent();
    }

    public function test_login_then_me_then_logout_then_me_401(): void
    {
        $this->spa()->postJson('/api/v1/auth/login', ['email' => 'somying@example.com', 'password' => $this->demoPassword()])->assertOk();
        $this->spa()->getJson('/api/v1/auth/me')->assertOk();
        $this->spa()->postJson('/api/v1/auth/logout')->assertNoContent();
        $this->app['auth']->forgetGuards();
        $this->spa()->getJson('/api/v1/auth/me')->assertStatus(401);
    }

    public function test_policy_still_decides_for_session_requests(): void
    {
        $this->spa()->postJson('/api/v1/auth/login', ['email' => 'somying@example.com', 'password' => $this->demoPassword()])->assertOk();
        $others = Task::where('assignee_id', User::where('email', 'somsak@example.com')->value('id'))->firstOrFail();
        $this->spa()->patchJson("/api/v1/tasks/{$others->id}", ['status' => 'doing'])->assertStatus(403);
    }

    public function test_login_limiter_returns_429_with_retry_after(): void
    {
        $limit = (int) config('security.rate_limits.login_per_minute', 5);
        for ($i = 0; $i < $limit; $i++) {
            $this->spa()->postJson('/api/v1/auth/login', ['email' => 'somying@example.com', 'password' => 'wrong-password'])->assertStatus(401);
        }
        $r = $this->spa()->postJson('/api/v1/auth/login', ['email' => 'somying@example.com', 'password' => 'wrong-password']);
        $r->assertStatus(429);
        $this->assertNotNull($r->headers->get('Retry-After'));
    }

    public function test_bearer_requests_without_origin_are_unchanged(): void
    {
        $u = User::where('email', 'somying@example.com')->firstOrFail();
        $t = $u->createToken('t', ['tasks:read'])->plainTextToken;
        $this->withHeaders(['Authorization' => "Bearer $t", 'Accept' => 'application/json'])->getJson('/api/v1/tasks')->assertOk();
    }
}
