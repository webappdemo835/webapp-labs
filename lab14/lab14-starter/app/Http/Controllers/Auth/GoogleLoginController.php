<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

/**
 * ล็อกอินด้วยบัญชี Google (OAuth 2.0 Authorization Code + PKCE ผ่าน Laravel Socialite)
 * - Socialite แลก code เป็น token แล้วเรียกข้อมูลผู้ใช้ (UserInfo) ให้ — ไม่ได้ตรวจ ID Token
 * - กฎบัญชี: ค้นหา/สร้างผู้ใช้ด้วย google_id (= sub ของ Google) เท่านั้น ไม่ผูกกับบัญชีเดิมด้วยอีเมล
 * - เก็บเท่าที่จำเป็น 3 อย่าง: google_id, ชื่อ, อีเมล (ไม่เก็บรูป access token หรือ refresh token)
 * - ทุกกรณีที่ล้ม: ไม่สร้างผู้ใช้ ไม่ล็อกอิน กลับหน้า /login พร้อมข้อความปลอดภัย และ log แค่ชนิดข้อผิดพลาด
 */
class GoogleLoginController extends Controller
{
    private const MSG_FAILED = 'เข้าสู่ระบบด้วย Google ไม่สำเร็จ กรุณาลองใหม่อีกครั้ง';

    private const MSG_CANCELLED = 'ยกเลิกการเข้าสู่ระบบด้วย Google แล้ว';

    private const MSG_REFUSED = 'เข้าสู่ระบบด้วยบัญชี Google นี้ไม่ได้ — ใช้วิธีเข้าสู่ระบบที่เคยใช้';

    /** GET /auth/google/redirect — ส่งผู้ใช้ไปหน้า consent ของ Google พร้อม state และ code_challenge (S256) */
    public function redirect(Request $request): RedirectResponse
    {
        $google = Socialite::driver('google')->enablePKCE();

        // ใช้ใน Lab ขั้นยกเลิก consent: ขอให้ Google แสดงหน้า consent ซ้ำ (รับค่านี้ค่าเดียว ค่าอื่นไม่ส่งต่อ)
        if ($request->query('prompt') === 'consent') {
            $google->with(['prompt' => 'consent']);
        }

        return $google->redirect();
    }

    /** GET /auth/google/callback — Google ส่งผู้ใช้กลับมาพร้อม code + state (หรือ error) */
    public function callback(Request $request): RedirectResponse
    {
        // ผู้ใช้กด "ยกเลิก" ที่หน้า consent (error=access_denied) หรือ Google ตอบ error อื่น
        if ($request->filled('error')) {
            return $request->query('error') === 'access_denied'
                ? $this->fail('access_denied', self::MSG_CANCELLED)
                : $this->fail('google_error', self::MSG_FAILED);
        }

        try {
            $googleUser = Socialite::driver('google')->enablePKCE()->user();
        } catch (InvalidStateException) {
            // state ในเซสชันไม่ตรงกับที่ Google ส่งกลับ (เช่น เปิดแอปด้วย localhost แต่ callback เป็น 127.0.0.1)
            return $this->fail('InvalidStateException', self::MSG_FAILED);
        } catch (ClientException) {
            // token endpoint ปฏิเสธการแลก code (เช่น invalid_grant: code หมดอายุ/ใช้ซ้ำ หรือ code_verifier ไม่ตรง)
            return $this->fail('token_exchange_rejected', self::MSG_FAILED);
        } catch (GuzzleException) {
            // เครือข่าย/TLS ล้ม (เช่น cURL error 60 เมื่อ PHP ไม่มีชุดใบรับรอง CA)
            return $this->fail('network_or_tls', self::MSG_FAILED);
        }

        $user = $this->resolveUser($googleUser);

        if ($user === null) {
            return $this->fail('account_rule', self::MSG_REFUSED);
        }

        Auth::login($user);
        $request->session()->regenerate(); // เปลี่ยน session id หลังล็อกอิน กัน session fixation

        return redirect()->intended(route('tasks.index'));
    }

    /**
     * ===== Lab 14 ขั้น 2: เขียนเมธอดนี้ตามกฎบัญชี (ส่วนอื่นของไฟล์แจกครบแล้ว ไม่ต้องแก้) =====
     * (1) ค้นหาผู้ใช้ที่ google_id ตรงกับ $googleUser->getId() (= sub ของ Google)
     *     พบ → คืนผู้ใช้นั้นเลย (ไม่เขียนทับอีเมล/ชื่อในเครื่อง แม้ Google ส่งค่าใหม่มา)
     * (2) ไม่พบ → สร้างได้เฉพาะเมื่อ $googleUser->getEmail() ไม่ว่าง
     *     และ ($googleUser->getRaw()['email_verified'] ?? false) === true
     *     ผ่าน → return $this->createGuestFromGoogle($googleUser);   ไม่ผ่าน → return null
     * คืน null = ไม่สร้าง ไม่ล็อกอิน (callback() แสดงข้อความปลอดภัยให้เอง)
     * ห้ามค้นหาด้วยอีเมลเพื่อผูกกับบัญชีเดิม (อีเมลที่ Google ส่งมาไม่พิสูจน์ว่าเป็นเจ้าของบัญชีเดิม — เสี่ยงยึดบัญชี)
     */
    protected function resolveUser(SocialiteUser $googleUser): ?User
    {
        return null;
    }

    /**
     * สร้างผู้ใช้ใหม่ role guest (สิทธิ์น้อยที่สุด) จาก 3 ฟิลด์ที่จำเป็น — password เป็น null
     * ชน unique (SQLSTATE 23505):
     *   - google_id ซ้ำ = callback สองคำขอของผู้ใช้คนเดียวกันมาพร้อมกัน → อ่านใหม่แล้วใช้ผู้ใช้คนเดิม (ไม่สร้างซ้ำ)
     *   - email ซ้ำกับบัญชีอื่น → คืน null = ไม่สร้าง ไม่ผูก ไม่ล็อกอิน (ข้อความกลาง ๆ ไม่บอกว่าอีเมลนี้มีบัญชีแล้ว)
     * DB::transaction ครอบการแทรก: ถ้าอยู่ใน transaction อื่นจะใช้ savepoint ทำให้ล้มแล้วยังอ่านต่อได้บน PostgreSQL
     */
    protected function createGuestFromGoogle(SocialiteUser $googleUser): ?User
    {
        try {
            return DB::transaction(fn () => User::forceCreate([
                'name' => $googleUser->getName() ?: $googleUser->getEmail(),
                'email' => $googleUser->getEmail(),
                'google_id' => $googleUser->getId(),
                'password' => null,
                'role' => 'guest',
            ]));
        } catch (UniqueConstraintViolationException) {
            return User::where('google_id', $googleUser->getId())->first();
        }
    }

    /** กลับหน้า /login พร้อมข้อความปลอดภัย + log เฉพาะชนิดข้อผิดพลาด (ไม่มี URL, code, state หรือข้อมูลบัญชี) */
    private function fail(string $type, string $message): RedirectResponse
    {
        Log::warning('google_login_failed', ['type' => $type]);

        return redirect()->route('login')->withErrors(['google' => $message]);
    }
}
