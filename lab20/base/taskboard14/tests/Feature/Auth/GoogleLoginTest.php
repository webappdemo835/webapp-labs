<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request as PsrRequest;
use GuzzleHttp\Psr7\Response as PsrResponse;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * ล็อกอินด้วย Google — provider จำลองด้วย Socialite::fake (ไม่ต่อ Google จริง, ไม่ใช้บัญชีจริง)
 * = หลักฐานของเส้นทางจำลอง: กฎบัญชี กรณีข้อมูลผิดปกติ และกรณีผิดพลาดของ callback ครบทุกกรณี
 * สิ่งที่การจำลองไม่พิสูจน์: หน้า consent จริง, การที่ Google ตรวจ state/PKCE, ใบรับรองและเครือข่ายจริง
 * เรียก callback ด้วย URL ตรง ๆ (/auth/google/callback) เพราะ starter ยังไม่มี route นี้
 */
#[Group('google')]
class GoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    private const SUB = '109876543210987654321';

    /** ผู้ใช้ Google สมมติ (ข้อมูลดิบแบบที่ Google ส่ง: sub อยู่ใน id, email_verified เป็น boolean) */
    private function googleUser(array $overrides = []): SocialiteUser
    {
        return SocialiteUser::fake(array_merge([
            'id' => self::SUB,
            'name' => 'ผู้ใช้ Google สมมติ',
            'email' => 'google.user@example.com',
            'email_verified' => true,
        ], $overrides));
    }

    private function hitCallback(string $query = 'code=fake-code&state=fake-state')
    {
        return $this->get('/auth/google/callback?'.$query);
    }

    private function assertRefused($response, string $message): void
    {
        $response->assertRedirect('/login')->assertSessionHasErrors(['google' => $message]);
        $this->assertGuest();
    }

    // ===== redirect (ทำงานได้แล้วใน starter) =====

    public function test_redirect_sends_state_and_pkce_s256_to_google(): void
    {
        $response = $this->get('/auth/google/redirect');

        $response->assertRedirect();
        $url = $response->headers->get('Location');
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/auth?', $url);
        parse_str(parse_url($url, PHP_URL_QUERY), $q);
        $this->assertSame('code', $q['response_type']);
        $this->assertSame('openid profile email', $q['scope']);
        $this->assertSame('http://127.0.0.1:8000/auth/google/callback', $q['redirect_uri']);
        $this->assertSame('S256', $q['code_challenge_method']);
        $this->assertSame(session('state'), $q['state']);
        $this->assertSame(96, strlen(session('code_verifier')));
        // code_challenge = base64url(SHA-256(code_verifier)) — Google ตรวจคู่นี้ตอนแลก code
        $expected = rtrim(strtr(base64_encode(hash('sha256', session('code_verifier'), true)), '+/', '-_'), '=');
        $this->assertSame($expected, $q['code_challenge']);
        $this->assertArrayNotHasKey('prompt', $q);
    }

    public function test_redirect_passes_prompt_consent(): void
    {
        parse_str(parse_url($this->get('/auth/google/redirect?prompt=consent')->headers->get('Location'), PHP_URL_QUERY), $q);
        $this->assertSame('consent', $q['prompt']);
    }

    /** รับ prompt ค่าเดียว (consent) — ค่าอื่นไม่ส่งต่อให้ Google (แยกเมธอด: provider ของ Socialite ถูกเก็บไว้ใช้ซ้ำในแอปเดียวกัน) */
    public function test_redirect_ignores_other_prompt_values(): void
    {
        parse_str(parse_url($this->get('/auth/google/redirect?prompt=none')->headers->get('Location'), PHP_URL_QUERY), $q);
        $this->assertArrayNotHasKey('prompt', $q);
    }

    // ===== กฎบัญชี =====

    public function test_first_login_creates_guest_with_three_fields_and_logs_in(): void
    {
        Socialite::fake('google', $this->googleUser());

        $this->hitCallback()->assertRedirect(route('tasks.index'));

        $user = User::where('google_id', self::SUB)->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('guest', $user->role);
        $this->assertSame('ผู้ใช้ Google สมมติ', $user->name);
        $this->assertSame('google.user@example.com', $user->email);
        $this->assertNull($user->password);
        // เก็บเท่าที่จำเป็น: ไม่มีคอลัมน์รูปหรือ token ของ Google
        $this->assertEmpty(array_intersect(Schema::getColumnListing('users'), ['avatar', 'google_token', 'google_refresh_token']));
    }

    public function test_second_login_uses_same_account(): void
    {
        Socialite::fake('google', $this->googleUser());
        $this->hitCallback();
        $first = Auth::id();
        Auth::logout();

        $this->hitCallback()->assertRedirect(route('tasks.index'));

        $this->assertSame($first, Auth::id());
        $this->assertSame(1, User::where('google_id', self::SUB)->count());
    }

    public function test_email_of_existing_password_account_is_not_linked(): void
    {
        $existing = User::factory()->create(['email' => 'google.user@example.com', 'role' => 'member']);
        Socialite::fake('google', $this->googleUser());

        $this->assertRefused($this->hitCallback(), 'เข้าสู่ระบบด้วยบัญชี Google นี้ไม่ได้ — ใช้วิธีเข้าสู่ระบบที่เคยใช้');

        $this->assertSame(1, User::count());
        $this->assertNull($existing->fresh()->google_id);
    }

    public function test_missing_email_is_refused(): void
    {
        Socialite::fake('google', $this->googleUser(['email' => null]));

        $this->assertRefused($this->hitCallback(), 'เข้าสู่ระบบด้วยบัญชี Google นี้ไม่ได้ — ใช้วิธีเข้าสู่ระบบที่เคยใช้');
        $this->assertSame(0, User::count());
    }

    public function test_unverified_email_is_refused(): void
    {
        Socialite::fake('google', $this->googleUser(['email_verified' => false]));

        $this->assertRefused($this->hitCallback(), 'เข้าสู่ระบบด้วยบัญชี Google นี้ไม่ได้ — ใช้วิธีเข้าสู่ระบบที่เคยใช้');
        $this->assertSame(0, User::count());
    }

    public function test_changed_google_email_with_same_sub_logs_in_without_overwriting_email(): void
    {
        $user = User::factory()->create(['google_id' => self::SUB, 'email' => 'old.address@example.com', 'password' => null, 'role' => 'guest']);
        Socialite::fake('google', $this->googleUser(['email' => 'new.address@example.com']));

        $this->hitCallback()->assertRedirect(route('tasks.index'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame('old.address@example.com', $user->fresh()->email);
    }

    public function test_two_concurrent_callbacks_create_one_user(): void
    {
        Socialite::fake('google', $this->googleUser());
        // จำลองคำขอที่สองที่แทรกแถวเดียวกันเสร็จก่อน: หลังคำสั่งค้นหาด้วย google_id ครั้งแรก แทรกแถวของ "อีกคำขอ" ทันที
        $competitorInserted = false;
        DB::listen(function (QueryExecuted $query) use (&$competitorInserted) {
            if (! $competitorInserted && str_starts_with($query->sql, 'select') && str_contains($query->sql, '"google_id" = ?')) {
                $competitorInserted = true;
                DB::table('users')->insert([
                    'name' => 'ผู้ใช้ Google สมมติ', 'email' => 'google.user@example.com', 'google_id' => self::SUB,
                    'password' => null, 'role' => 'guest', 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        });

        $this->hitCallback()->assertRedirect(route('tasks.index'));

        $this->assertTrue($competitorInserted);
        $this->assertSame(1, User::where('google_id', self::SUB)->count());
        $this->assertAuthenticatedAs(User::where('google_id', self::SUB)->sole());
    }

    public function test_duplicate_google_id_is_rejected_by_database(): void
    {
        User::factory()->create(['google_id' => self::SUB]);

        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);
        User::factory()->create(['google_id' => self::SUB]);
    }

    // ===== บัญชี Google อย่างเดียว (password เป็น null) =====

    public function test_google_only_account_cannot_use_password_login(): void
    {
        User::factory()->create(['email' => 'google.only@example.com', 'google_id' => self::SUB, 'password' => null, 'role' => 'guest']);

        $this->assertFalse(Auth::attempt(['email' => 'google.only@example.com', 'password' => '']));
        $this->post('/login', ['email' => 'google.only@example.com', 'password' => 'anything'])
            ->assertRedirect()->assertSessionHasErrors('email');
        $this->post('/login', ['email' => 'google.only@example.com', 'password' => ''])
            ->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    public function test_no_password_or_verification_routes_exist(): void
    {
        $names = array_keys(Route::getRoutes()->getRoutesByName());
        $this->assertSame([], array_values(array_filter($names,
            fn ($n) => str_starts_with($n, 'password.') || str_starts_with($n, 'verification.'))));
    }

    // ===== กรณีผิดพลาดของ callback: ไม่สร้าง ไม่ล็อกอิน ข้อความปลอดภัย log แค่ชนิด =====

    public function test_user_cancelled_consent(): void
    {
        Log::spy();

        $this->assertRefused($this->hitCallback('error=access_denied&state=fake-state'), 'ยกเลิกการเข้าสู่ระบบด้วย Google แล้ว');

        $this->assertSame(0, User::count());
        Log::shouldHaveReceived('warning')->once()->with('google_login_failed', ['type' => 'access_denied']);
    }

    public function test_other_google_error(): void
    {
        Log::spy();

        $this->assertRefused($this->hitCallback('error=server_error&state=fake-state'), 'เข้าสู่ระบบด้วย Google ไม่สำเร็จ กรุณาลองใหม่อีกครั้ง');

        $this->assertSame(0, User::count());
        Log::shouldHaveReceived('warning')->once()->with('google_login_failed', ['type' => 'google_error']);
    }

    public function test_state_mismatch_with_real_provider(): void
    {
        // ไม่ใช้ fake: provider จริงของ Socialite เทียบ state ในเซสชัน (ไม่มี) กับใน URL → InvalidStateException ก่อนติดต่อ Google
        Log::spy();

        $response = $this->hitCallback('code=fake-code&state=state-from-another-browser');

        $this->assertRefused($response, 'เข้าสู่ระบบด้วย Google ไม่สำเร็จ กรุณาลองใหม่อีกครั้ง');
        $response->assertDontSee('InvalidStateException');
        $this->assertSame(0, User::count());
        Log::shouldHaveReceived('warning')->once()->with('google_login_failed', ['type' => 'InvalidStateException']);
    }

    public function test_expired_or_reused_code_invalid_grant(): void
    {
        Log::spy();
        Socialite::fake('google', fn () => throw new ClientException('invalid_grant',
            new PsrRequest('POST', 'https://oauth2.googleapis.com/token'),
            new PsrResponse(400, ['Content-Type' => 'application/json'], '{"error":"invalid_grant"}')));

        $this->assertRefused($this->hitCallback(), 'เข้าสู่ระบบด้วย Google ไม่สำเร็จ กรุณาลองใหม่อีกครั้ง');

        $this->assertSame(0, User::count());
        Log::shouldHaveReceived('warning')->once()->with('google_login_failed', ['type' => 'token_exchange_rejected']);
    }

    public function test_network_or_tls_failure(): void
    {
        Log::spy();
        Socialite::fake('google', fn () => throw new ConnectException(
            'cURL error 60: SSL certificate problem: unable to get local issuer certificate',
            new PsrRequest('POST', 'https://oauth2.googleapis.com/token')));

        $response = $this->hitCallback();

        $this->assertRefused($response, 'เข้าสู่ระบบด้วย Google ไม่สำเร็จ กรุณาลองใหม่อีกครั้ง');
        $response->assertDontSee('cURL');
        $this->assertSame(0, User::count());
        Log::shouldHaveReceived('warning')->once()->with('google_login_failed', ['type' => 'network_or_tls']);
    }
}
