<?php

namespace Tests\Feature\Ai;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\ActsAsApiUser;
use Tests\TestCase;

/**
 * เทสต์ตัวอย่าง 5 เคสของ POST /api/v1/ai/suggestions (ชุดแจก) — กลุ่มต้องเขียนที่เหลือให้ครบ 12 พฤติกรรมตามโจทย์
 * Http::fake() จำลอง ai-service; Http::preventStrayRequests() กันคำขอหลุดไปปลายทางจริง
 */
class AiSuggestionSampleTest extends TestCase
{
    use ActsAsApiUser;
    use RefreshDatabase;

    private array $good = ['category' => 'test', 'confidence' => 0.8321,
        'scores' => ['design' => 0.0, 'code' => 0.1559, 'test' => 0.8321, 'docs' => 0.012],
        'model_version' => 'tinynb-ba3c2b75', 'needs_review' => false];

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.ai.url' => 'http://ai.test', 'services.ai.key' => 'test-service-key-0123456789abcdef']);
        Http::preventStrayRequests();
    }

    private function suggest(string $role, array $body)
    {
        return $this->asApiUser(User::factory()->create(['role' => $role]))->postJson('/api/v1/ai/suggestions', $body);
    }

    public function test_success(): void
    {
        Http::fake(['*' => Http::response($this->good, 200)]);
        $this->suggest('member', ['title' => 'เขียนเทสต์ตะกร้า'])->assertOk()->assertJsonPath('data.category', 'test');
        Http::assertSentCount(1);
    }

    public function test_5xx_then_success_retries_once(): void
    {
        Http::fake(['*' => Http::sequence()->push([], 500)->push($this->good, 200, ['Content-Type' => 'application/json'])]);
        $this->suggest('member', ['title' => 'เขียนเทสต์ตะกร้า'])->assertOk();
        Http::assertSentCount(2);
    }

    public function test_upstream_429_becomes_503_with_retry_after(): void
    {
        Http::fake(['*' => Http::response([], 429, ['Retry-After' => '7'])]);
        $this->suggest('member', ['title' => 'เขียนเทสต์ตะกร้า'])->assertStatus(503)->assertHeader('Retry-After', '7');
        Http::assertSentCount(1);
    }

    public function test_invalid_title_is_local_422_and_nothing_is_sent(): void
    {
        Http::fake();
        $this->suggest('member', ['title' => ''])->assertStatus(422);
        Http::assertNothingSent();
    }

    public function test_guest_is_403_and_nothing_is_sent(): void
    {
        Http::fake();
        $this->suggest('guest', ['title' => 'เขียนเทสต์ตะกร้า'])->assertForbidden();
        Http::assertNothingSent();
    }
}
