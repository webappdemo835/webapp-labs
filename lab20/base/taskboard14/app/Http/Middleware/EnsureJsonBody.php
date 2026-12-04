<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\UnsupportedMediaTypeHttpException;

/**
 * API นี้รับเนื้อหาแบบ application/json อย่างเดียว (POST, PUT, PATCH)
 * Laravel ไม่ตอบ 400 ให้เอง: JSON ที่ผิดรูปถูกแปลงเป็นข้อมูลว่าง แล้วได้ 422 "ต้องกรอกชื่อ" ที่ชวนเข้าใจผิด
 *   Content-Type ไม่ใช่ application/json → 415
 *   เนื้อหาไม่ใช่ JSON ที่ถูกรูป → 400
 *   JSON ถูกรูปแต่ระดับบนสุดไม่ใช่ object ([], 123, "text", null) → 400
 */
class EnsureJsonBody
{
    public function handle(Request $request, Closure $next): Response
    {
        if (in_array($request->getMethod(), ['POST', 'PUT', 'PATCH'], true)) {
            $type = strtolower(trim(explode(';', (string) $request->header('Content-Type'))[0]));
            if ($type !== 'application/json') {
                throw new UnsupportedMediaTypeHttpException('API นี้รับเนื้อหาแบบ application/json เท่านั้น');
            }

            $body = $request->getContent();
            if (! json_validate($body)) {
                throw new BadRequestHttpException('เนื้อหาของคำขอต้องเป็น JSON object ที่ถูกรูปแบบ');
            }
            // json_validate ตรวจแค่ไวยากรณ์ — แปลงแบบไม่ใช้ assoc จึงแยก {} (object) กับ [] (array) ได้
            if (! is_object(json_decode($body))) {
                throw new BadRequestHttpException('เนื้อหาของคำขอต้องเป็น JSON object ที่ถูกรูปแบบ');
            }
        }

        return $next($request);
    }
}
