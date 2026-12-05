<?php

/**
 * check-security.php — ตรวจ security headers / HSTS / 429 / CORS ของ API ที่กำลังรัน (การบ้าน 14 ส่วน A)
 *
 * วิธีใช้ (PowerShell ในรากโปรเจกต์ ขณะ php artisan serve รันอยู่อีกหน้าต่าง):
 *   php check-security.php http://127.0.0.1:8000
 *   php check-security.php http://127.0.0.1:8000 --origin=http://127.0.0.1:8001 --api=/api/v1/bookings --page=/privacy
 * ตัวเลือก (ทุกตัวมีค่าเริ่มต้น):
 *   --origin=URL         origin ของหน้าบ้านที่ .env อนุญาต (CORS_ALLOWED_ORIGINS)        ค่าเริ่มต้น http://127.0.0.1:8001
 *   --denied-origin=URL  origin ที่ต้องไม่ได้รับอนุญาต                                     ค่าเริ่มต้น http://evil.example
 *   --page=PATH          หน้าเว็บที่ Laravel ตอบ (ไม่ใช่ไฟล์ static ใต้ public/)            ค่าเริ่มต้น /privacy
 *   --api=PATH           เส้นทาง API ที่ต้องยืนยันตัวตน (สคริปต์ยิงแบบไม่ส่ง credential)   ค่าเริ่มต้น /api/v1/bookings
 *   --max=N              จำนวนคำขอสูงสุดตอนหา 429 ของ limiter ตาม IP                        ค่าเริ่มต้น 300
 *   --skip-429           ไม่ยิงหา 429 (เช่น ตอนรันกับลิมิตสูงของ Newman)
 *
 * สิ่งที่สคริปต์ทำ: ส่งคำขอ HTTP ไปที่ URL ที่ให้เท่านั้น (ใช้ ext-curl ของ PHP) — ไม่อ่าน .env ไม่ใช้รหัสผ่าน/token ไม่เขียนไฟล์ ไม่แตะฐานข้อมูล
 * ผลข้างเคียงเดียว: การหา 429 ใช้โควตาของ limiter ตาม IP ของเครื่องนี้จนหมด → หลังรันรอตาม Retry-After (ไม่เกิน 1 นาที)
 *   หรือ php artisan cache:clear ก่อนใช้ API ต่อ; ถ้าลิมิตสูง (เช่น 1000) ให้ตั้ง RATE_LIMIT_IP ต่ำชั่วคราว + config:clear แล้วคืนค่าเดิม
 * ผลลัพธ์: บรรทัด PASS/FAIL ต่อข้อ + สรุป; exit code 0 = ผ่านทุกข้อ, 1 = มีข้อไม่ผ่าน, 2 = ใช้งานผิด/ต่อเซิร์ฟเวอร์ไม่ได้
 * curl ไม่บังคับใช้ CORS — สคริปต์ตรวจแค่ header ที่เซิร์ฟเวอร์ตอบ ผลในเบราว์เซอร์จริงตรวจด้วย cors-test.html
 */

if (! extension_loaded('curl')) {
    fwrite(STDERR, "ต้องเปิด extension=curl ใน php.ini ก่อน\n");
    exit(2);
}

$args = array_slice($argv, 1);
$base = null;
$opt = ['origin' => 'http://127.0.0.1:8001', 'denied-origin' => 'http://evil.example', 'page' => '/privacy',
    'api' => '/api/v1/bookings', 'max' => '300', 'skip-429' => false];
foreach ($args as $a) {
    if (preg_match('/^--([a-z0-9-]+)(?:=(.*))?$/', $a, $m)) {
        if (! array_key_exists($m[1], $opt)) {
            fwrite(STDERR, "ไม่รู้จักตัวเลือก --{$m[1]}\n");
            exit(2);
        }
        $opt[$m[1]] = $m[2] ?? true;
    } elseif ($base === null) {
        $base = rtrim($a, '/');
    }
}
if ($base === null || ! preg_match('#^https?://[^/]+$#', $base)) {
    fwrite(STDERR, "ใช้: php check-security.php http://127.0.0.1:8000 [--origin=...] [--page=...] [--api=...] [--max=N] [--skip-429]\n");
    exit(2);
}

/** ส่งคำขอ 1 ครั้ง คืน [status, headers (ชื่อตัวพิมพ์เล็ก => ค่า)] — ไม่ตามการ redirect */
function request(string $method, string $url, array $headers = []): array
{
    $h = [];
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_NOBODY => $method === 'HEAD',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_HEADERFUNCTION => function ($ch, $line) use (&$h) {
            if (str_contains($line, ':')) {
                [$k, $v] = explode(':', $line, 2);
                $h[strtolower(trim($k))] = trim($v);
            }

            return strlen($line);
        },
    ]);
    curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $err = curl_error($ch);
    if ($status === 0) {
        fwrite(STDERR, "ต่อ {$url} ไม่ได้: {$err} — เปิด php artisan serve แล้วหรือยัง?\n");
        exit(2);
    }

    return [$status, $h];
}

$results = [];
function check(string $name, bool $ok, string $detail): void
{
    global $results;
    $results[] = $ok;
    printf("%s  %s — %s\n", $ok ? 'PASS' : 'FAIL', $name, $detail);
}
$show = fn (array $h, string $k) => $h[$k] ?? '(ไม่มี)';

echo "check-security.php → {$base}  (origin ที่อนุญาต {$opt['origin']}, origin ที่ไม่อนุญาต {$opt['denied-origin']})\n\n";

// 1) security headers บนหน้าที่ Laravel ตอบ
[$st, $h] = request('GET', $base.$opt['page']);
check("headers หน้าเว็บ {$opt['page']} (status {$st})", isset($h['content-security-policy']), 'Content-Security-Policy: '.$show($h, 'content-security-policy'));
check("X-Frame-Options/frame-ancestors {$opt['page']}", strtoupper($h['x-frame-options'] ?? '') === 'DENY' || str_contains($h['content-security-policy'] ?? '', "frame-ancestors 'none'"),
    'X-Frame-Options: '.$show($h, 'x-frame-options'));
check("X-Content-Type-Options {$opt['page']}", strtolower($h['x-content-type-options'] ?? '') === 'nosniff', $show($h, 'x-content-type-options'));
check("Referrer-Policy {$opt['page']}", isset($h['referrer-policy']), $show($h, 'referrer-policy'));

// 2) HSTS: ผ่าน HTTP ต้องไม่มี (RFC 6797 §7.2), ผ่าน HTTPS ต้องมี
if (str_starts_with($base, 'http://')) {
    check('HSTS ไม่ส่งผ่าน HTTP', ! isset($h['strict-transport-security']), 'Strict-Transport-Security: '.$show($h, 'strict-transport-security'));
} else {
    check('HSTS ส่งผ่าน HTTPS', isset($h['strict-transport-security']), 'Strict-Transport-Security: '.$show($h, 'strict-transport-security'));
}

// 3) API ที่ไม่ส่ง credential: 401 + security headers + CORS ของ origin ที่อนุญาต
[$st, $h] = request('GET', $base.$opt['api'], ['Accept: application/json', 'Origin: '.$opt['origin']]);
check("API ไม่ส่ง credential {$opt['api']}", $st === 401 && isset($h['x-content-type-options']), "status {$st}, nosniff: ".$show($h, 'x-content-type-options'));
check('401 มี CORS ของ origin ที่อนุญาต', ($h['access-control-allow-origin'] ?? '') === $opt['origin'], 'Access-Control-Allow-Origin: '.$show($h, 'access-control-allow-origin'));
check('ไม่ใช้ * ใน Access-Control-Allow-Origin', ($h['access-control-allow-origin'] ?? '') !== '*', $show($h, 'access-control-allow-origin'));

// 4) preflight จาก origin ที่อนุญาต / ไม่อนุญาต
$pre = fn (string $origin) => request('OPTIONS', $base.$opt['api'], ['Origin: '.$origin,
    'Access-Control-Request-Method: POST', 'Access-Control-Request-Headers: authorization,content-type']);
[$st, $h] = $pre($opt['origin']);
check('preflight origin ที่อนุญาต', ($h['access-control-allow-origin'] ?? '') === $opt['origin'] && stripos($h['access-control-allow-methods'] ?? '', 'POST') !== false,
    "status {$st}, Allow-Origin: ".$show($h, 'access-control-allow-origin').', Allow-Methods: '.$show($h, 'access-control-allow-methods').', Allow-Headers: '.$show($h, 'access-control-allow-headers'));
check('preflight ไม่เปิด credentials', ! isset($h['access-control-allow-credentials']), 'Access-Control-Allow-Credentials: '.$show($h, 'access-control-allow-credentials'));
[$st, $h] = $pre($opt['denied-origin']);
check('preflight origin ที่ไม่อนุญาต', ($h['access-control-allow-origin'] ?? '') !== $opt['denied-origin'] && ($h['access-control-allow-origin'] ?? '') !== '*',
    "status {$st}, Allow-Origin: ".$show($h, 'access-control-allow-origin').' (ต้องไม่ใช่ '.$opt['denied-origin'].' และไม่ใช่ *)');

// 5) 429 ของ limiter ตาม IP (ยิงแบบไม่ส่ง credential จนได้ 429 หรือครบ --max)
if ($opt['skip-429'] === false) {
    $max = max(1, (int) $opt['max']);
    $got = null;
    for ($i = 1; $i <= $max; $i++) {
        [$st, $h] = request('GET', $base.$opt['api'], ['Accept: application/json', 'Origin: '.$opt['origin']]);
        if ($st === 429) {
            $got = $i;
            break;
        }
    }
    if ($got === null) {
        check('ได้ 429 เมื่อเกินลิมิต', false, "ยิง {$max} ครั้งยังไม่ได้ 429 (ลิมิตสูงกว่า --max? ตั้ง RATE_LIMIT_IP ต่ำชั่วคราว)");
    } else {
        check('ได้ 429 เมื่อเกินลิมิต', true, "ครั้งที่ {$got}, Content-Type: ".$show($h, 'content-type'));
        check('429 มี Retry-After', isset($h['retry-after']), 'Retry-After: '.$show($h, 'retry-after'));
        check('429 มี X-RateLimit-*', isset($h['x-ratelimit-limit']) && isset($h['x-ratelimit-remaining']),
            'X-RateLimit-Limit: '.$show($h, 'x-ratelimit-limit').', X-RateLimit-Remaining: '.$show($h, 'x-ratelimit-remaining'));
        check('429 มี CORS ของ origin ที่อนุญาต', ($h['access-control-allow-origin'] ?? '') === $opt['origin'],
            'Access-Control-Allow-Origin: '.$show($h, 'access-control-allow-origin'));
        check('429 เปิดให้ JavaScript อ่าน Retry-After', stripos($h['access-control-expose-headers'] ?? '', 'Retry-After') !== false,
            'Access-Control-Expose-Headers: '.$show($h, 'access-control-expose-headers'));
        check('429 มี security headers', isset($h['x-content-type-options']), 'X-Content-Type-Options: '.$show($h, 'x-content-type-options'));
    }
}

$fail = count(array_filter($results, fn ($ok) => ! $ok));
printf("\nสรุป: ผ่าน %d / %d ข้อ%s\n", count($results) - $fail, count($results), $fail ? " — ไม่ผ่าน {$fail} ข้อ" : '');
if ($opt['skip-429'] === false) {
    echo "หมายเหตุ: โควตาตาม IP ของเครื่องนี้ถูกใช้หมดแล้ว — รอตาม Retry-After หรือ php artisan cache:clear ก่อนใช้ API ต่อ\n";
}
exit($fail ? 1 : 0);
