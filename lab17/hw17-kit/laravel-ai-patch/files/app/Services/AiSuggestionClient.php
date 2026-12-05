<?php

namespace App\Services;

use GuzzleHttp\Exception\NetworkTimeoutException;
use GuzzleHttp\Exception\ResponseTimeoutException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/**
 * ตัวเรียก ai-service (Laravel -> Python) — URL และคีย์มาจาก config/services.php <- .env เท่านั้น
 * คีย์นี้เป็นคีย์ของบริการ (AI_SERVICE_KEY) คนละชุดกับ Sanctum token/คุกกี้ของผู้ใช้ และไม่ส่งต่อออกไปที่ใดนอกจาก ai-service
 *
 * ตารางตัดสิน retry (ตารางเดียวที่โค้ด สไลด์ และเทสต์ใช้ร่วมกัน) — ลองทั้งหมด 2 ครั้ง (ครั้งแรก + ซ้ำอีก 1 ครั้ง) เฉพาะ:
 *   (ก) ConnectionException ทุกชนิด (ปฏิเสธการเชื่อมต่อ, connect timeout, หมดเวลารวม timeout)
 *   (ข) upstream ตอบ 500/502/503/504
 * ไม่ลองซ้ำ (นับ 1 ครั้ง): 429, 3xx, 4xx, 204, 501, 505–599, และ 200 ที่ไม่ผ่านตัวตรวจ
 * การแยก 504/502 เป็นนโยบายของแอปนี้ ทดสอบกับ Guzzle รุ่นที่ pin ใน composer.lock — ไม่ใช่กฎสากลของ HTTP
 */
final class AiSuggestionClient
{
    public const RETRY_STATUS = [500, 502, 503, 504];

    /** จำนวนคำขอออกครั้งล่าสุด (ใช้ใน log และเทสต์; ไม่ใช่ข้อมูลผู้ใช้) */
    public static int $attempts = 0;

    /**
     * @return array{status:int,title:string,detail?:string,category:string,headers?:array<string,string>,body?:array<string,mixed>}
     */
    public function suggest(string $title): array
    {
        self::$attempts = 0;
        try {
            $res = Http::baseUrl((string) config('services.ai.url'))
                ->withToken((string) config('services.ai.key'))
                ->accept('application/json, application/problem+json')->asJson()   // 200 = application/json, ข้อผิดพลาด = application/problem+json (RFC 9457)
                ->withoutRedirecting()                       // 3xx = คำตอบสุดท้ายของ upstream ไม่ตาม ไม่ส่ง Authorization ไปที่อื่น
                ->connectTimeout(1)                          // เวลาสร้างการเชื่อมต่อ
                ->timeout(3)                                 // เวลารวมต่อหนึ่งความพยายาม (ไม่ใช่ read timeout โดยเฉพาะ)
                ->withRequestMiddleware(function ($request) {
                    self::$attempts++;

                    return $request;
                })
                ->retry(2, 200, fn ($e) => $e instanceof ConnectionException
                    || ($e instanceof RequestException && in_array($e->response->status(), self::RETRY_STATUS, true)), throw: false)
                ->post('/v1/suggestions', ['title' => $title]);
        } catch (ConnectionException $e) {                    // throw:false ไม่กัน ConnectionException — ต้องจับแยกจากการตรวจ response
            $p = $e->getPrevious();                           // แยกด้วยชนิดของ exception ไม่ตรวจข้อความ

            return ($p instanceof NetworkTimeoutException || $p instanceof ResponseTimeoutException)
                ? ['status' => 504, 'title' => 'Gateway Timeout', 'detail' => 'บริการ AI ตอบช้าเกินกำหนด', 'category' => 'timeout']
                : ['status' => 502, 'title' => 'Bad Gateway', 'detail' => 'เชื่อมต่อบริการ AI ไม่ได้', 'category' => 'unreachable'];
        }

        $status = $res->status();
        if ($status === 429) {                                // โควตาของ upstream -> 503 ไม่ใช่ 429 ของเรา
            $ra = (string) $res->header('Retry-After');

            return ['status' => 503, 'title' => 'Service Unavailable', 'detail' => 'บริการ AI ยุ่ง ลองใหม่ภายหลัง',
                'category' => 'upstream_busy', 'headers' => ['Retry-After' => ctype_digit($ra) ? $ra : '30']];
        }
        if ($status !== 200) {                                // 3xx, 4xx (รวม 401/403 = คีย์ของเราผิด), 5xx, 204 — บันทึกเฉพาะ status
            if (in_array($status, [401, 403], true)) {
                logger()->error('ai upstream rejected the service key', ['status' => $status]);
            }

            return ['status' => 502, 'title' => 'Bad Gateway', 'detail' => 'บริการ AI ใช้งานไม่ได้ชั่วคราว', 'category' => 'upstream_error'];
        }
        if (! str_starts_with(strtolower((string) $res->header('Content-Type')), 'application/json')) {
            return ['status' => 502, 'title' => 'Bad Gateway', 'detail' => 'คำตอบจากบริการ AI ผิดรูป', 'category' => 'bad_response'];
        }
        $json = $res->json();
        if (! UpstreamSuggestion::valid($json)) {
            return ['status' => 502, 'title' => 'Bad Gateway', 'detail' => 'คำตอบจากบริการ AI ผิดรูป', 'category' => 'bad_response'];
        }

        return ['status' => 200, 'title' => 'OK', 'category' => 'ok', 'body' => $json];
    }
}
