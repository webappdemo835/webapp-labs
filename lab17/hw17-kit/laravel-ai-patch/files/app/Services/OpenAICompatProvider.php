<?php

namespace App\Services;

use GuzzleHttp\Exception\NetworkTimeoutException;
use GuzzleHttp\Exception\ResponseTimeoutException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/**
 * [เสริม] adapter สำหรับผู้ให้บริการที่ใช้รูปแบบ POST {base_url}/chat/completions (OpenAI-compatible)
 * เขียนและทดสอบกับ upstream จำลองเท่านั้น — ไม่เรียกผู้ให้บริการจริงในรายวิชา (ข้อมูลที่ส่งออกต้องเป็นข้อมูลสมมติ)
 * เลือกใช้ด้วย AI_PROVIDER=http (ค่าเริ่มต้น tinynb) โดย controller/React ไม่ต้องเปลี่ยน
 * ใช้ withoutRedirecting() และตารางตัดสิน retry เดียวกับ AiSuggestionClient; รูปผลลัพธ์เหมือนกัน
 * ข้อแตกต่าง: LLM ไม่ให้คะแนน จึงตอบ one-hot และ needs_review = true เสมอ (มนุษย์ตรวจทุกครั้ง)
 */
final class OpenAICompatProvider
{
    public static int $attempts = 0;

    /** @return array{status:int,title:string,detail?:string,category:string,headers?:array<string,string>,body?:array<string,mixed>} */
    public function suggest(string $title): array
    {
        self::$attempts = 0;
        $model = (string) config('services.ai.http.model');
        try {
            $res = Http::baseUrl((string) config('services.ai.http.base_url'))
                ->withToken((string) config('services.ai.http.key'))
                ->acceptJson()->asJson()->withoutRedirecting()
                ->connectTimeout(1)->timeout(3)
                ->withRequestMiddleware(function ($request) {
                    self::$attempts++;

                    return $request;
                })
                ->retry(2, 200, fn ($e) => $e instanceof ConnectionException
                    || ($e instanceof RequestException && in_array($e->response->status(), AiSuggestionClient::RETRY_STATUS, true)), throw: false)
                ->post('/chat/completions', [
                    'model' => $model, 'temperature' => 0,
                    'messages' => [
                        ['role' => 'system', 'content' => 'Reply with JSON only: {"category":"design|code|test|docs"} for the task title.'],
                        ['role' => 'user', 'content' => $title],
                    ],
                ]);
        } catch (ConnectionException $e) {
            $p = $e->getPrevious();

            return ($p instanceof NetworkTimeoutException || $p instanceof ResponseTimeoutException)
                ? ['status' => 504, 'title' => 'Gateway Timeout', 'detail' => 'ผู้ให้บริการ AI ตอบช้าเกินกำหนด', 'category' => 'timeout']
                : ['status' => 502, 'title' => 'Bad Gateway', 'detail' => 'เชื่อมต่อผู้ให้บริการ AI ไม่ได้', 'category' => 'unreachable'];
        }
        if ($res->status() === 429) {
            $ra = (string) $res->header('Retry-After');

            return ['status' => 503, 'title' => 'Service Unavailable', 'detail' => 'ผู้ให้บริการ AI ยุ่ง ลองใหม่ภายหลัง', 'category' => 'upstream_busy', 'headers' => ['Retry-After' => ctype_digit($ra) ? $ra : '30']];
        }
        if ($res->status() !== 200 || ! str_starts_with(strtolower((string) $res->header('Content-Type')), 'application/json')) {
            return ['status' => 502, 'title' => 'Bad Gateway', 'detail' => 'ผู้ให้บริการ AI ใช้งานไม่ได้ชั่วคราว', 'category' => 'upstream_error'];
        }
        $content = $res->json('choices.0.message.content');
        $answer = is_string($content) ? json_decode($content, true) : null;
        $category = is_array($answer) ? ($answer['category'] ?? null) : null;
        if (! is_string($category) || ! in_array($category, UpstreamSuggestion::CLASSES, true)) {
            return ['status' => 502, 'title' => 'Bad Gateway', 'detail' => 'คำตอบจากผู้ให้บริการ AI ผิดรูป', 'category' => 'bad_response'];
        }
        $scores = array_fill_keys(UpstreamSuggestion::CLASSES, 0.0);
        $scores[$category] = 1.0;

        return ['status' => 200, 'title' => 'OK', 'category' => 'ok', 'body' => [
            'category' => $category, 'confidence' => 1.0, 'scores' => $scores,
            'model_version' => 'http-'.substr(hash('sha256', $model), 0, 8), 'needs_review' => true,
        ]];
    }
}
