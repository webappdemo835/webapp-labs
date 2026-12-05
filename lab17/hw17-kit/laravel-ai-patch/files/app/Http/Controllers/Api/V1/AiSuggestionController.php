<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Problems\Problem;
use App\Services\AiSuggestionClient;
use App\Services\OpenAICompatProvider;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * POST /api/v1/ai/suggestions — ผู้ใช้ที่ล็อกอินและมีสิทธิ์สร้างงานเท่านั้น (Policy create ของ Task: guest = 403)
 * ตรวจ input ของผู้ใช้ก่อนเรียกออกเสมอ (422 ท้องถิ่น = ไม่มีคำขอออก) แล้วจึงเรียก ai-service
 */
class AiSuggestionController extends Controller
{
    public function __invoke(Request $request, AiSuggestionClient $client, OpenAICompatProvider $http): JsonResponse
    {
        $t0 = hrtime(true);
        $requestId = (string) Str::uuid();
        $errors = $this->validationErrors($request->json()->all());
        if ($errors) {
            $this->log($requestId, 422, $t0, 'validation', 0);

            return Problem::response(422, 'ข้อมูลไม่ผ่านการตรวจสอบ', 'มีข้อมูลบางช่องไม่ถูกต้อง',
                'https://example.com/problems/validation-error', ['errors' => $errors], ['X-Request-Id' => $requestId]);
        }
        $provider = config('services.ai.provider') === 'http' ? $http : $client;
        $r = $provider->suggest((string) $request->json('title'));
        $this->log($requestId, $r['status'], $t0, $r['category'], $provider::$attempts);
        if ($r['status'] === 200) {
            return response()->json(['data' => $r['body']], 200, ['X-Request-Id' => $requestId]);
        }

        return Problem::response($r['status'], $r['title'], $r['detail'] ?? null, headers: ($r['headers'] ?? []) + ['X-Request-Id' => $requestId]);
    }

    /**
     * errors สร้างจาก allow-list: คีย์ = ชื่อฟิลด์ของสัญญาเราเท่านั้น (title) นอกนั้นรวมเป็น body
     * ข้อความตายตัวตามกฎที่ไม่ผ่าน — ไม่คัดลอกชื่อ property หรือค่าที่ผู้ใช้ส่งมากลับไป
     * @param  array<mixed>  $input
     * @return array<string,list<string>>
     */
    private function validationErrors(array $input): array
    {
        $errors = [];
        if (array_diff(array_keys($input), ['title'])) {
            $errors['body'] = ['มีฟิลด์ที่ไม่รู้จัก'];
        }
        $v = Validator::make(['title' => $input['title'] ?? null], ['title' => ['required', 'string', 'max:100']]);
        if ($v->fails()) {
            $msg = ['Required' => 'ต้องระบุชื่องาน', 'String' => 'ชื่องานต้องเป็นข้อความ', 'Max' => 'ชื่องานยาวเกิน 100 ตัวอักษร'];
            foreach (array_keys($v->failed()['title']) as $rule) {
                $errors['title'][] = $msg[$rule] ?? 'ข้อมูลไม่ถูกต้อง';
            }
        }

        return $errors;
    }

    /** log หนึ่งบรรทัด JSON ต่อคำขอ: เฉพาะ request_id, method, route, status, latency_ms, error_category, attempts (ไม่มีชื่องาน/คีย์/ข้อความ exception) */
    private function log(string $requestId, int $status, int $t0, string $category, int $attempts): void
    {
        Log::build(['driver' => 'single', 'path' => storage_path('logs/ai-suggestions.log')])->info('ai_suggestion', [
            'request_id' => $requestId, 'method' => 'POST', 'route' => 'api/v1/ai/suggestions', 'status' => $status,
            'latency_ms' => (int) round((hrtime(true) - $t0) / 1e6), 'error_category' => $category, 'attempts' => $attempts,
        ]);
    }
}
