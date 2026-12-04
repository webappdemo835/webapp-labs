<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * กรณี 429 ทั้งหมดอยู่ที่นี่ (ไม่อยู่ใน Postman collection): ตั้งลิมิตต่ำในเทสต์ผ่าน config() + ล้างตัวนับก่อนทุกเคส
 * คีย์ของตัวนับ = md5(ชื่อ limiter + ค่าที่ by()) ตามที่ ThrottleRequests ของ Laravel สร้าง
 */
#[Group('security')]
class RateLimitTest extends TestCase
{
    use RefreshDatabase;

    private function useToken(User $user): string
    {
        return $user->createToken('rate-limit-test', ['tasks:read'], now()->addDay())->plainTextToken;
    }

    public function test_api_limiter_is_per_user_and_returns_429_problem_with_headers(): void
    {
        config(['security.rate_limits.api_per_minute' => 3]);
        $a = User::factory()->create(['role' => 'admin']);
        $b = User::factory()->create(['role' => 'admin']);
        RateLimiter::clear(md5('api'.$a->id));
        RateLimiter::clear(md5('api'.$b->id));
        $tokenA = $this->useToken($a);
        $tokenB = $this->useToken($b);

        foreach ([2, 1, 0] as $remaining) {
            $this->withToken($tokenA)->getJson('/api/v1/tasks')->assertOk()
                ->assertHeader('X-RateLimit-Limit', 3)->assertHeader('X-RateLimit-Remaining', $remaining);
            $this->app['auth']->forgetGuards();
        }

        $this->withToken($tokenA)->getJson('/api/v1/tasks')
            ->assertTooManyRequests()
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertHeader('Retry-After')
            ->assertHeader('X-RateLimit-Limit', 3)
            ->assertHeader('X-RateLimit-Remaining', 0)
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertJsonPath('status', 429);
        $this->app['auth']->forgetGuards();

        // ผู้ใช้อีกคนจาก IP เดียวกันยังมีโควตาของตัวเอง
        $this->withToken($tokenB)->getJson('/api/v1/tasks')->assertOk()->assertHeader('X-RateLimit-Remaining', 2);
    }

    public function test_ip_limiter_counts_unauthenticated_requests_and_429_keeps_cors_headers(): void
    {
        config(['security.rate_limits.ip_per_minute' => 3]);
        RateLimiter::clear(md5('ip127.0.0.1'));
        $origin = ['Origin' => 'http://127.0.0.1:8001', 'Accept' => 'application/json'];

        foreach ([2, 1, 0] as $remaining) {
            $this->get('/api/v1/tasks', $origin)->assertUnauthorized()
                ->assertHeader('X-RateLimit-Remaining', $remaining)
                ->assertHeader('Access-Control-Allow-Origin', 'http://127.0.0.1:8001');
        }

        $this->get('/api/v1/tasks', $origin)
            ->assertTooManyRequests()
            ->assertHeader('Retry-After')
            ->assertHeader('Access-Control-Allow-Origin', 'http://127.0.0.1:8001')
            ->assertHeader('Access-Control-Expose-Headers', 'Location, Retry-After, X-RateLimit-Limit, X-RateLimit-Remaining')
            ->assertHeader('X-Frame-Options', 'DENY');
    }

    public function test_ip_limiter_ignores_web_pages(): void
    {
        config(['security.rate_limits.ip_per_minute' => 1]);
        RateLimiter::clear(md5('ip127.0.0.1'));

        foreach (range(1, 3) as $_) {
            $this->get('/login')->assertOk()->assertHeaderMissing('X-RateLimit-Limit');
        }
    }

    public function test_login_limiter_per_email_and_ip(): void
    {
        config(['security.rate_limits.login_per_minute' => 2]);
        $key = md5('login'.'somchai@example.com|127.0.0.1');
        RateLimiter::clear($key);

        $this->post('/login', ['email' => 'somchai@example.com', 'password' => 'wrong'])->assertRedirect();
        $this->post('/login', ['email' => 'somchai@example.com', 'password' => 'wrong'])->assertRedirect();
        $this->post('/login', ['email' => 'somchai@example.com', 'password' => 'wrong'])
            ->assertTooManyRequests()->assertHeader('Retry-After');
    }

    public function test_token_issuing_limiter_per_user(): void
    {
        config(['security.rate_limits.tokens_per_hour' => 1]);
        $user = User::factory()->create(['role' => 'admin']);
        RateLimiter::clear(md5('tokens'.$user->id));

        $this->actingAs($user)->post('/settings/tokens', ['name' => 'ตัวที่ 1', 'abilities' => ['tasks:read']])->assertRedirect();
        $this->actingAs($user)->post('/settings/tokens', ['name' => 'ตัวที่ 2', 'abilities' => ['tasks:read']])->assertTooManyRequests();
        $this->assertSame(1, $user->tokens()->count());
    }
}
