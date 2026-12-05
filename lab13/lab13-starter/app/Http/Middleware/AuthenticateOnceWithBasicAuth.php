<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

/**
 * ยืนยันตัวตนของ API ด้วย HTTP Basic แบบ stateless (ไม่เริ่ม session ไม่ส่งคุกกี้)
 * ผู้เรียกส่ง Authorization: Basic base64(อีเมล:รหัสผ่าน) มากับทุกคำขอ
 * ไม่ส่งหรือผิด = Laravel โยน UnauthorizedHttpException ที่มี WWW-Authenticate: Basic (ไม่มี realm)
 *   จึงโยนใหม่พร้อม realm ที่ RFC 7617 §2 บังคับ → 401 + WWW-Authenticate: Basic realm="taskboard"
 *
 * implements AuthenticatesRequests (interface ว่าง) เพื่อให้ Laravel เรียงให้ทำงานก่อน SubstituteBindings
 * คำขอที่ไม่มีตัวตนจึงได้ 401 เสมอ แม้ id ในเส้นทางไม่มีอยู่จริง (ไม่บอกคนนอกว่ามีงาน id นี้หรือไม่)
 */
class AuthenticateOnceWithBasicAuth implements AuthenticatesRequests
{
    public const CHALLENGE = 'Basic realm="taskboard"';

    public function handle(Request $request, Closure $next): Response
    {
        try {
            Auth::onceBasic('email'); // ผ่าน = null, ไม่ผ่าน = โยนข้อยกเว้น
        } catch (UnauthorizedHttpException $e) {
            throw new UnauthorizedHttpException(self::CHALLENGE, $e->getMessage(), $e);
        }

        return $next($request);
    }
}
