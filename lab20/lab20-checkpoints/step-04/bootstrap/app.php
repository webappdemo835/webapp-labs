<?php

use App\Exceptions\DuplicateTaskTitle;
use App\Exceptions\InvalidStatusTransition;
use App\Exceptions\InvalidTaskTitle;
use App\Http\Middleware\EnsureJsonBody;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Problems\Problem;
use App\Models\Task;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withBroadcasting(__DIR__.'/../routes/channels.php', ['prefix' => 'api', 'middleware' => ['api', 'auth:sanctum']])
    ->withMiddleware(function (Middleware $middleware): void {
        // ลำดับของ API: ยืนยันตัวตน (401) → หา Model (404) → ตรวจเนื้อหา JSON (400/415) → สิทธิ์ abilities/can: (403)
        $middleware->statefulApi();
        $middleware->appendToPriorityList(SubstituteBindings::class, EnsureJsonBody::class);

        // global ต่อท้าย (append) = ทำงานหลัง HandleCors: คำตอบ 429 ของ limiter ip จึงยังมี header CORS
        // (prepend จะวาง limiter ก่อน HandleCors → 429 ไม่มี Access-Control-Allow-Origin และ JavaScript อ่าน Retry-After ไม่ได้)
        // SecurityHeaders อยู่นอก limiter → header ความปลอดภัยติดมากับ 429 ด้วย
        $middleware->append([SecurityHeaders::class, ThrottleRequests::class.':ip']);

        // ability ของ Sanctum token: abilities:a,b = ต้องมีครบทุกตัว / ability:a,b = มีตัวใดตัวหนึ่ง
        $middleware->alias([
            'abilities' => CheckAbilities::class,
            'ability' => CheckForAnyAbility::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // ===== API: ข้อผิดพลาดทุกแบบเป็น application/problem+json (RFC 9457) =====
        // ลงทะเบียนก่อนตัวจัดการฝั่งเว็บ ทุก callback คืน null เมื่อไม่ใช่คำขอ api/* (ตัวแรกที่คืนค่าไม่ null ชนะ)
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());

        $exceptions->render(
            function (ValidationException $e, Request $request) {
                if (! $request->is('api/*')) {
                    return null;
                }

                return Problem::response(422, 'ข้อมูลไม่ผ่านการตรวจสอบ',
                    'มีข้อมูลบางช่องไม่ถูกต้อง',
                    'https://example.com/problems/validation-error',
                    ['errors' => $e->errors()]);
            });

        $exceptions->render(function (
            InvalidStatusTransition|DuplicateTaskTitle $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }
            $p = 'https://example.com/problems/';

            return $e instanceof InvalidStatusTransition
                ? Problem::response(409, 'เปลี่ยนสถานะข้ามขั้นไม่ได้',
                    $e->getMessage(), $p.'invalid-status-transition')
                : Problem::response(409, 'ชื่องานซ้ำ', $e->getMessage(),
                    $p.'duplicate-title');
        });

        // ด่านสำรองของ Service: ชื่อว่าง/ยาวเกินที่หลุด Form Request มา → 422 รูปเดียวกับ validation
        $exceptions->render(function (InvalidTaskTitle $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return Problem::response(422, 'ข้อมูลไม่ผ่านการตรวจสอบ', 'มีข้อมูลบางช่องไม่ถูกต้อง',
                'https://example.com/problems/validation-error', ['errors' => ['title' => [$e->getMessage()]]]);
        });

        // 400 401 403 404 405 415 429 ... : ใช้ status และ header ของ exception (405 คง Allow, 429 คง Retry-After/X-RateLimit-*)
        // 403 รวมกรณี token ไม่มี ability (MissingAbilityException สืบจาก AuthorizationException → Laravel แปลงเป็น 403)
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }
            $status = $e->getStatusCode();
            $detail = match ($status) {
                401 => 'ต้องยืนยันตัวตนก่อนใช้ API',
                403 => 'บัญชีนี้ไม่มีสิทธิ์ทำรายการนี้',
                // หา Model ไม่พบ: Laravel แปลง ModelNotFoundException เป็น 404 โดยเก็บตัวเดิมไว้ใน getPrevious()
                404 => $e->getPrevious() instanceof ModelNotFoundException && $e->getPrevious()->getModel() === Task::class
                    ? 'ไม่พบงานหมายเลข '.implode(', ', $e->getPrevious()->getIds())
                    : null,
                405 => null, // ดู method ที่ใช้ได้ใน header Allow
                429 => 'ส่งคำขอถี่เกินกำหนด รอตามจำนวนวินาทีใน Retry-After แล้วลองใหม่',
                default => $e->getMessage(),
            };

            return Problem::response($status, null, $detail, headers: $e->getHeaders());
        });

        // ลงทะเบียนสุดท้าย: ข้อผิดพลาดอื่นทั้งหมด → 500 ไม่เปิดเผยรายละเอียด (ยังบันทึกใน storage/logs/laravel.log)
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*') || $e instanceof HttpResponseException) {
                return null;
            }
            if ($e instanceof AuthenticationException) {
                // ไม่ส่ง token / token ผิด / หมดอายุ / ถูกเพิกถอน → 401 เดียวกัน ไม่บอกว่าผิดเพราะอะไร
                return Problem::response(401, null, 'ต้องส่ง API token ที่ถูกต้องใน header Authorization: Bearer', headers: ['WWW-Authenticate' => 'Bearer']);
            }

            return Problem::response(500, null, 'เกิดข้อผิดพลาดภายในระบบ');
        });

        // ===== หน้าเว็บ (เดิม): ข้อยกเว้นทางธุรกิจ → กลับฟอร์มเดิมพร้อมข้อความไทยและค่าที่กรอกไว้ =====
        $exceptions->render(function (InvalidStatusTransition|DuplicateTaskTitle|InvalidTaskTitle $e, Request $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return null; // ไม่ตอบเอง: ตัวจัดการที่ลงทะเบียนไว้ก่อนหรือค่าเริ่มต้นของ Laravel ตอบแทน
            }

            $field = $e instanceof InvalidStatusTransition ? 'status' : 'title';

            return back()->withInput()->withErrors([$field => $e->getMessage()]);
        });
    })->create();
