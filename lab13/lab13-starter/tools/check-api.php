<?php

declare(strict_types=1);

/**
 * check-api.php — ตรวจ API กับสัญญา ทีละคำขอ แล้วพิมพ์ PASS/FAIL (รันได้ทั้ง PowerShell, Command Prompt และ Git Bash)
 *
 *   php tools/check-api.php --suite=lab --target=direct                 พฤติกรรมของ Laravel ที่ http://127.0.0.1:8000
 *   php tools/check-api.php --suite=lab --target=proxy                  ผ่าน Prism proxy ที่ http://127.0.0.1:4011
 *   php tools/check-api.php --suite=integration --target=direct         webhook + notifications/test (ต้องรัน partner-sim)
 *
 * ตัวเลือก: --base=URL (เปลี่ยนที่อยู่ของ API หรือ proxy)  --password=รหัสสาธิต
 *           --admin= --member= --guest= (อีเมลของบัญชีสาธิต 3 บทบาท)  --member-task=id --guest-task=id
 *           (integration) --sim=โฟลเดอร์ partner-sim  --user-id=ผู้รับข้อความทดสอบ  --case=down|bad-token
 *
 * แต่ละคำขอติดป้าย 1 ใน 5 ชนิด และมีผลที่คาดของ direct กับ proxy แยกกัน:
 *   ถูกสัญญา        ถึง Laravel                         ได้ 2xx ไม่มี header sl-violations
 *   ผิด schema      Prism ตอบเองโดยไม่ส่งต่อ (proxy)    401/422 ที่ type ขึ้นต้น https://stoplight.io/prism/errors#
 *   ผิดสิทธิ์        ถึง Laravel                         403 ไม่มี violation
 *   ผิดกฎธุรกิจ      ถึง Laravel                         4xx ของ Laravel ไม่มี violation
 *   ตรวจตรงเท่านั้น  ไม่ยิงผ่าน proxy                    405/404 ของ path, 400, 415
 * สคริปต์สร้างงานของตัวเอง (ชื่อมีเวลาต่อท้าย) อ่าน id จาก Location แล้วลบเมื่อจบ จึงรันซ้ำได้
 * คำขอที่อ่านข้อมูลตั้งต้นต้องเริ่มจาก php artisan migrate:fresh --seed (งาน doing 2 งาน)
 */

$opt = getopt('', ['suite::', 'target::', 'base::', 'password::', 'admin::', 'member::', 'guest::',
    'member-task::', 'guest-task::', 'sim::', 'user-id::', 'no-phone-user::', 'case::', 'help']);
if (isset($opt['help'])) {
    echo file_get_contents(__FILE__, false, null, 0, 1600);
    exit(0);
}
$suite = $opt['suite'] ?? 'lab';
$target = $opt['target'] ?? 'direct';
if (! in_array($suite, ['lab', 'integration'], true) || ! in_array($target, ['direct', 'proxy'], true)) {
    fwrite(STDERR, "ใช้ --suite=lab|integration และ --target=direct|proxy\n");
    exit(2);
}
$base = rtrim($opt['base'] ?? ($target === 'proxy' ? 'http://127.0.0.1:4011' : 'http://127.0.0.1:8000'), '/');
$password = $opt['password'] ?? 'taskboard-demo-2026';
$users = [
    'admin' => $opt['admin'] ?? 'somchai@example.com',
    'member' => $opt['member'] ?? 'somying@example.com',
    'guest' => $opt['guest'] ?? 'somsri@example.com',
];

const PRISM_TYPE = 'https://stoplight.io/prism/errors#';
$results = ['pass' => 0, 'fail' => 0, 'skip' => 0];

/** ส่งคำขอ 1 ครั้ง คืน [status, headers (ตัวพิมพ์เล็ก), body, json] */
function http(string $method, string $url, ?string $user, ?string $body = null, array $headers = []): array
{
    global $password;
    $ch = curl_init($url);
    $respHeaders = [];
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_HEADERFUNCTION => function ($ch, $line) use (&$respHeaders) {
            if (str_contains($line, ':')) {
                [$k, $v] = explode(':', $line, 2);
                $respHeaders[strtolower(trim($k))] = trim($v);
            }

            return strlen($line);
        },
    ]);
    if ($user !== null) {
        curl_setopt($ch, CURLOPT_USERPWD, $user.':'.$password);
    }
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    $out = curl_exec($ch);
    if ($out === false) {
        fwrite(STDERR, "ต่อ {$url} ไม่ได้: ".curl_error($ch)."\nตรวจว่าเซิร์ฟเวอร์ (php artisan serve / Prism proxy) ทำงานอยู่\n");
        exit(2);
    }

    return [curl_getinfo($ch, CURLINFO_RESPONSE_CODE), $respHeaders, $out, json_decode($out, true)];
}

/**
 * ตรวจ 1 คำขอ
 * $expect: status, type (ส่วนต้นของ Content-Type), headers (ชื่อ => ส่วนที่ต้องมี), prism (true = ต้องเป็นคำตอบของ Prism),
 *          check (closure รับ json คืนข้อความผิด หรือ null)
 */
function check(string $kind, string $label, array $res, array $expect): void
{
    global $results, $target;
    [$status, $headers, , $json] = $res;
    $problems = [];
    if ($status !== $expect['status']) {
        $problems[] = "status {$status} (คาด {$expect['status']})";
    }
    $type = strtolower(trim(explode(';', $headers['content-type'] ?? '-')[0]));
    if (isset($expect['type']) && $type !== $expect['type']) {
        $problems[] = "Content-Type {$type} (คาด {$expect['type']})";
    }
    foreach ($expect['headers'] ?? [] as $name => $part) {
        if (! str_contains($headers[strtolower($name)] ?? '', $part)) {
            $problems[] = "ไม่มี header {$name}: {$part}";
        }
    }
    if ($target === 'proxy') {
        $isPrism = is_array($json) && str_starts_with((string) ($json['type'] ?? ''), PRISM_TYPE);
        if (($expect['prism'] ?? false) !== $isPrism) {
            $problems[] = $isPrism ? 'Prism ตอบเอง (คาดว่าถึง Laravel)' : 'ถึง Laravel (คาดว่า Prism ปฏิเสธเอง)';
        }
        if (isset($headers['sl-violations'])) {
            $problems[] = 'sl-violations: '.$headers['sl-violations'];
        }
    }
    if (isset($expect['check']) && ($msg = $expect['check']($json, $headers)) !== null) {
        $problems[] = $msg;
    }
    $line = sprintf('%-16s %s → %d %s', "[{$kind}]", $label, $status, $type);
    if ($problems === []) {
        $results['pass']++;
        echo "PASS {$line}\n";
    } else {
        $results['fail']++;
        echo "FAIL {$line}\n     ".implode("\n     ", $problems)."\n";
    }
}

function skip(string $label): void
{
    global $results;
    $results['skip']++;
    printf("SKIP %-16s %s (ตรวจเฉพาะ --target=direct)\n", '[ตรวจตรงเท่านั้น]', $label);
}

function finish(): never
{
    global $results, $suite, $target;
    printf("\nสรุป %s/%s: ผ่าน %d ไม่ผ่าน %d ข้าม %d\n", $suite, $target, $results['pass'], $results['fail'], $results['skip']);
    exit($results['fail'] === 0 ? 0 : 1);
}

$json = ['Content-Type: application/json', 'Accept: application/json'];
$problem = 'application/problem+json';

if ($suite === 'lab') {
    require __DIR__.'/check-api-lab.php';
} else {
    require __DIR__.'/check-api-integration.php';
}
finish();
