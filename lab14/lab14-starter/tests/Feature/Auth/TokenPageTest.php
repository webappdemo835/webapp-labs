<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * หน้า "API Token ของฉัน" (/settings/tokens): ออก (ability + วันหมดอายุ, แสดงครั้งเดียว), รายการ, เพิกถอน
 * เป็นฟังก์ชันที่ไวต่อความปลอดภัย: ต้องล็อกอิน, CSRF, FormRequest, guest ขอ write ไม่ได้, token ของคนอื่นได้ 404
 */
#[Group('token-page')]
class TokenPageTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'admin'): User
    {
        return User::factory()->create(['role' => $role]);
    }

    public function test_guest_visitor_is_redirected_to_login(): void
    {
        $this->get('/settings/tokens')->assertRedirect('/login');
    }

    public function test_index_lists_only_my_tokens_without_secret(): void
    {
        $me = $this->user();
        $other = $this->user('member');
        $mine = $me->createToken('มือถือของฉัน', ['tasks:read'], now()->addDays(7));
        $other->createToken('ของคนอื่น', ['tasks:read'], now()->addDays(7));

        $response = $this->actingAs($me)->get('/settings/tokens');

        $response->assertOk()
            ->assertSee('มือถือของฉัน')
            ->assertSee('tasks:read')
            ->assertDontSee('ของคนอื่น')
            ->assertDontSee(explode('|', $mine->plainTextToken)[1]);
    }

    public function test_store_creates_token_with_abilities_and_expiry_and_shows_it_once(): void
    {
        $me = $this->user();

        $response = $this->actingAs($me)->post('/settings/tokens', [
            'name' => 'มือถือของฉัน', 'abilities' => ['tasks:read'], 'expires_in_days' => 30,
        ]);

        $response->assertRedirect('/settings/tokens')->assertSessionHas('plainTextToken');
        $this->assertSame(1, $me->tokens()->count(), 'ต้องมี token ใหม่ 1 ตัว');
        $token = $me->tokens()->first();
        $this->assertSame('มือถือของฉัน', $token->name);
        $this->assertSame(['tasks:read'], $token->abilities);
        $this->assertTrue($token->expires_at->between(now()->addDays(30)->subMinute(), now()->addDays(30)->addMinute()));

        // แสดงครั้งเดียว: หน้าถัดไปมี token แต่โหลดอีกครั้งไม่มีแล้ว
        $plain = session('plainTextToken');
        $this->get('/settings/tokens')->assertSee($plain);
        $this->get('/settings/tokens')->assertDontSee($plain);
    }

    public function test_store_defaults_to_seven_days(): void
    {
        $me = $this->user();

        $this->actingAs($me)->post('/settings/tokens', ['name' => 'ค่าเริ่มต้น', 'abilities' => ['tasks:read']])
            ->assertRedirect('/settings/tokens');

        $this->assertSame(1, $me->tokens()->count(), 'ต้องมี token ใหม่ 1 ตัว');
        $this->assertTrue($me->tokens()->first()->expires_at->between(now()->addDays(7)->subMinute(), now()->addDays(7)->addMinute()));
    }

    public function test_store_rejects_bad_input(): void
    {
        $me = $this->user();

        $this->actingAs($me)->post('/settings/tokens', ['name' => '', 'abilities' => ['tasks:admin'], 'expires_in_days' => 365])
            ->assertSessionHasErrors(['name', 'abilities.0', 'expires_in_days']);
        $this->actingAs($me)->post('/settings/tokens', ['name' => str_repeat('ก', 51), 'abilities' => ['tasks:read']])
            ->assertSessionHasErrors(['name']);
        $this->assertSame(0, $me->tokens()->count());
    }

    public function test_guest_role_can_request_read_only(): void
    {
        $guest = $this->user('guest');

        $this->actingAs($guest)->post('/settings/tokens', ['name' => 'อ่านอย่างเดียว', 'abilities' => ['tasks:read', 'tasks:write']])
            ->assertSessionHasErrors(['abilities']);
        $this->assertSame(0, $guest->tokens()->count());

        $this->actingAs($guest)->post('/settings/tokens', ['name' => 'อ่านอย่างเดียว', 'abilities' => ['tasks:read']])
            ->assertRedirect('/settings/tokens');
        $this->assertSame(1, $guest->tokens()->count(), 'ต้องมี token ใหม่ 1 ตัว');
        $this->assertSame(['tasks:read'], $guest->tokens()->first()->abilities);
    }

    public function test_store_without_csrf_token_gets_419(): void
    {
        $me = $this->user();

        // Laravel ข้ามการตรวจ CSRF เมื่อรันเทสต์ → แทนด้วยคลาสลูกที่ไม่ข้าม เฉพาะเทสต์นี้
        $this->app->bind(PreventRequestForgery::class, fn ($app) => new class($app, $app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests()
            {
                return false;
            }
        });
        $this->actingAs($me)->post('/settings/tokens', ['name' => 'ไม่มี csrf', 'abilities' => ['tasks:read']])
            ->assertStatus(419);
        $this->assertSame(0, $me->tokens()->count());
    }

    public function test_destroy_revokes_my_token(): void
    {
        $me = $this->user();
        $token = $me->createToken('จะเพิกถอน', ['tasks:read'], now()->addDays(7))->accessToken;

        $this->actingAs($me)->delete("/settings/tokens/{$token->id}")->assertRedirect('/settings/tokens');

        $this->assertModelMissing($token);
    }

    public function test_destroy_token_of_another_user_gets_404_and_keeps_it(): void
    {
        $me = $this->user();
        $other = $this->user('member');
        $theirs = $other->createToken('ของคนอื่น', ['tasks:read'], now()->addDays(7))->accessToken;

        $this->actingAs($me)->delete("/settings/tokens/{$theirs->id}")->assertNotFound();

        $this->assertModelExists($theirs);
    }
}
