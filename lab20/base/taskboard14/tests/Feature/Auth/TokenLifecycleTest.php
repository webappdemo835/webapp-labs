<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * วงจรชีวิตของ token ด้วย token ที่ออกจริง: createToken()->plainTextToken + withToken()
 * (ไม่ใช้ Sanctum::actingAs ซึ่งข้ามตัวตรวจ token)
 * หมายเหตุ: ในเทสต์ แอปตัวเดียวรับหลายคำขอ guard จึงจำผู้ใช้ของคำขอก่อนไว้ — เรียก forgetGuards() ก่อนคำขอถัดไป
 * (คำขอจริงแต่ละครั้งเริ่มโปรเซส/แอปใหม่ ไม่มีปัญหานี้)
 */
#[Group('token-lifecycle')]
class TokenLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    public function test_issued_token_gets_200(): void
    {
        $plain = $this->admin()->createToken('มือถือของฉัน', ['tasks:read'], now()->addDays(7))->plainTextToken;

        $this->withToken($plain)->getJson('/api/v1/tasks')->assertOk();
    }

    public function test_database_stores_sha256_hash_not_the_token(): void
    {
        $new = $this->admin()->createToken('มือถือของฉัน', ['tasks:read'], now()->addDays(7));
        [$id, $secret] = explode('|', $new->plainTextToken, 2);

        $row = DB::table('personal_access_tokens')->where('id', $id)->first();
        $this->assertSame(64, strlen($row->token));
        $this->assertSame(hash('sha256', $secret), $row->token);
        $this->assertStringNotContainsString($secret, json_encode($row));
    }

    public function test_random_token_gets_401(): void
    {
        $this->admin();

        $this->withToken('1|'.str_repeat('x', 40))->getJson('/api/v1/tasks')
            ->assertUnauthorized()
            ->assertHeader('WWW-Authenticate', 'Bearer');
    }

    public function test_correct_id_with_wrong_secret_gets_401(): void
    {
        $new = $this->admin()->createToken('มือถือของฉัน', ['tasks:read'], now()->addDays(7));
        $id = explode('|', $new->plainTextToken)[0];

        $this->withToken($id.'|'.str_repeat('a', 40))->getJson('/api/v1/tasks')->assertUnauthorized();
    }

    public function test_expired_token_gets_401(): void
    {
        $plain = $this->admin()->createToken('หมดอายุแล้ว', ['tasks:read'], now()->subMinute())->plainTextToken;

        $this->withToken($plain)->getJson('/api/v1/tasks')->assertUnauthorized();
    }

    public function test_revoked_token_gets_401_on_next_call(): void
    {
        $admin = $this->admin();
        $new = $admin->createToken('จะเพิกถอน', ['tasks:read'], now()->addDays(7));

        $this->withToken($new->plainTextToken)->getJson('/api/v1/tasks')->assertOk();

        $new->accessToken->delete(); // เพิกถอน = ลบแถวของ token
        $this->app['auth']->forgetGuards();

        $this->withToken($new->plainTextToken)->getJson('/api/v1/tasks')->assertUnauthorized();
    }

    public function test_using_token_updates_last_used_at(): void
    {
        $new = $this->admin()->createToken('ดูเวลาใช้ล่าสุด', ['tasks:read'], now()->addDays(7));
        $this->assertNull($new->accessToken->fresh()->last_used_at);

        $this->withToken($new->plainTextToken)->getJson('/api/v1/tasks')->assertOk();

        $this->assertNotNull($new->accessToken->fresh()->last_used_at);
    }

    public function test_real_read_only_token_cannot_post(): void
    {
        $plain = $this->admin()->createToken('อ่านอย่างเดียว', ['tasks:read'], now()->addDays(7))->plainTextToken;

        $this->withToken($plain)->postJson('/api/v1/tasks', ['project_id' => 1, 'title' => 'ไม่ควรถูกสร้าง'])
            ->assertForbidden();
    }
}
