<?php

/**
 * ชุด --suite=integration: POST /api/v1/notifications/test (งานแบบรอผล) + POST /api/v1/webhooks/notify
 * ใช้ตัวแปรจาก check-api.php ($opt, $base, $users, $json, $problem, $target)
 * ต้องรัน partner-sim แล้ว (php -S 127.0.0.1:9100 partner-sim/router.php) และ PARTNER_* ใน .env ตรงกับ partner-sim/.env
 *
 *   --sim=../partner-sim     โฟลเดอร์ partner-sim (สคริปต์ตั้งโหมดด้วย sim.php และส่ง webhook ด้วย send-webhook.php)
 *   --user-id=1              ผู้รับข้อความทดสอบ (ต้องมีเบอร์โทร)   --no-phone-user=ID  ผู้ใช้ที่ไม่มีเบอร์ (ไม่บังคับ)
 *   --case=down              ปิด partner-sim ก่อน แล้วรันเฉพาะกรณีต่อไม่ได้ (คาด 503)
 *   --case=bad-token         ตั้ง PARTNER_TOKEN ผิดใน .env ของ Laravel ก่อน (php artisan config:clear) คาด 502
 * โหมด slow ใช้เวลาราว 25 วินาที (ผู้เรียกเลิกรอใน ~10 วินาที แล้วรอให้ partner-sim ทำคำขอที่ค้างจนครบ)
 */

if ($target !== 'direct') {
    fwrite(STDERR, "suite=integration ตรวจพฤติกรรมของ Laravel โดยตรงเท่านั้น ใช้ --target=direct\n");
    exit(2);
}

$sim = rtrim($opt['sim'] ?? '../partner-sim', '/\\');
if (! is_file("{$sim}/sim.php")) {
    fwrite(STDERR, "ไม่พบ {$sim}/sim.php — ระบุโฟลเดอร์ partner-sim ด้วย --sim=...\n");
    exit(2);
}
$userId = (int) ($opt['user-id'] ?? 1);
$url = "{$base}/api/v1/notifications/test";
$hook = "{$base}/api/v1/webhooks/notify";

/** เรียก sim.php แล้วคืนข้อความที่พิมพ์ */
function sim(string $args): string
{
    global $sim;

    return (string) shell_exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg("{$sim}/sim.php").' '.$args.' 2>&1');
}

/** จำนวนคำขอที่ partner-sim ได้รับตั้งแต่ตั้งโหมด (= จำนวนครั้งที่ส่ง) */
function sends(): int
{
    return preg_match('/counter\s*=\s*(\d+)/', sim('status'), $m) ? (int) $m[1] : -1;
}

/** ส่งข้อความทดสอบ 1 ครั้งแบบรอผล คืน [res, วินาที] */
function notify(string $message = 'ข้อความทดสอบจาก check-api'): array
{
    global $url, $users, $json, $userId;
    $t0 = microtime(true);
    $res = http('POST', $url, $users['admin'], json_encode(['user_id' => $userId, 'message' => $message], JSON_UNESCAPED_UNICODE), $json);

    return [$res, microtime(true) - $t0];
}

/** ตรวจผลของ 1 โหมด: status ที่คาด + จำนวนครั้งที่ส่ง */
function mode(string $label, string $simArgs, int $status, int $expectSends, array $extra = []): ?array
{
    global $problem;
    sim('reset');
    sim($simArgs);
    [$res, $secs] = notify();
    $count = sends();
    $expect = ($status === 202
        ? ['status' => 202, 'type' => 'application/json',
            'check' => fn ($j) => str_starts_with((string) ($j['data']['partner_message_id'] ?? ''), 'msg_') ? null : 'ไม่มี data.partner_message_id']
        : ['status' => $status, 'type' => $problem]) + $extra;
    $expect['check'] ??= null;
    $inner = $expect['check'];
    $expect['check'] = function ($j, $h) use ($inner, $count, $expectSends) {
        if ($inner !== null && ($msg = $inner($j, $h)) !== null) {
            return $msg;
        }

        return $expectSends < 0 || $count === $expectSends ? null : "partner-sim ได้รับ {$count} คำขอ (คาด {$expectSends})";
    };
    check('ผลการเชื่อมต่อ', $expectSends < 0 ? sprintf('%s (%.1f วินาที)', $label, $secs) : sprintf('%s (partner-sim ได้รับ %d คำขอ, %.1f วินาที)', $label, $count, $secs), $res, $expect);

    return $res[3];
}

echo "ตรวจ {$base} (suite=integration, partner-sim จาก {$sim})\n";

// ---------- กรณีที่ต้องตั้งเครื่องเอง ----------
if (isset($opt['case'])) {
    [$res, $secs] = notify();
    match ($opt['case']) {
        'down' => check('ผลการเชื่อมต่อ', sprintf('down: ปิด partner-sim (%.1f วินาที)', $secs), $res, ['status' => 503, 'type' => $problem]),
        'bad-token' => check('ผลการเชื่อมต่อ', sprintf('token ผิด (%.1f วินาที)', $secs), $res, [
            'status' => 502, 'type' => $problem,
            'check' => fn ($j) => str_contains(json_encode($j), 'token') ? 'คำตอบบอกเรื่อง token ให้ผู้เรียก' : null,
        ]),
        default => print("--case ที่มี: down, bad-token\n"),
    };
    finish();
}

// ---------- ข้อมูลเข้าและสิทธิ์ของ endpoint ทดสอบ ----------
$ok = json_encode(['user_id' => $userId, 'message' => 'ทดสอบ'], JSON_UNESCAPED_UNICODE);
check('ผิด schema', 'POST notifications/test ไม่ส่ง Basic', http('POST', $url, null, $ok, $json), ['status' => 401, 'type' => $problem]);
check('ผิดสิทธิ์', 'POST notifications/test โดย member', http('POST', $url, $users['member'], $ok, $json), ['status' => 403, 'type' => $problem]);
check('ตรวจตรงเท่านั้น', 'POST notifications/test JSON ผิดรูป', http('POST', $url, $users['admin'], '{"user_id": 1', $json), ['status' => 400, 'type' => $problem]);
check('ตรวจตรงเท่านั้น', 'POST notifications/test text/plain', http('POST', $url, $users['admin'], 'x', ['Content-Type: text/plain']), ['status' => 415, 'type' => $problem]);
check('ผิด schema', 'POST ข้อความยาว 161 ตัวอักษร', http('POST', $url, $users['admin'],
    json_encode(['user_id' => $userId, 'message' => str_repeat('ก', 161)]), $json), ['status' => 422, 'type' => $problem]);
check('ผิด schema', 'POST มีฟิลด์ foo', http('POST', $url, $users['admin'],
    json_encode(['user_id' => $userId, 'message' => 'x', 'foo' => 1]), $json), ['status' => 422, 'type' => $problem]);
check('ผิดกฎธุรกิจ', 'POST user_id ที่ไม่มี', http('POST', $url, $users['admin'],
    json_encode(['user_id' => 999999, 'message' => 'x']), $json), ['status' => 422, 'type' => $problem]);
if (isset($opt['no-phone-user'])) {
    check('ผิดกฎธุรกิจ', 'POST ผู้ใช้ที่ไม่มีเบอร์', http('POST', $url, $users['admin'],
        json_encode(['user_id' => (int) $opt['no-phone-user'], 'message' => 'x']), $json), ['status' => 422, 'type' => $problem]);
}

// ---------- 5 โหมดที่ตั้งด้วย sim.php (down และ token ผิดใช้ --case) ----------
$normal = mode('ปกติ', 'mode normal', 202, 1);
mode('fail-503 --fail=2', 'mode fail-503 --fail=2', 202, 3);
mode('fail-503 --fail=4', 'mode fail-503 --fail=4', 502, 3);
mode('rate-limit', 'mode rate-limit', 202, 2);
mode('broken-json', 'mode broken-json', 502, 1);
// ผู้เรียกเลิกรอทุกครั้งก่อน partner-sim ตอบ จึงไม่นับจำนวนที่ partner-sim ได้รับตอนนี้ (ยังทำอยู่)
mode('slow', 'mode slow', 504, -1);
// partner-sim ยังทำคำขอที่ผู้เรียกเลิกรอแล้วต่อ (ทีละคำขอ คำขอละ 5 วินาที) — รอให้ครบ 3 คำขอก่อนล้างสถานะ
for ($i = 0; $i < 30 && sends() < 3; $i++) {
    sleep(1);
}
echo '     partner-sim ทำคำขอโหมด slow ที่ค้างครบ '.sends()." คำขอ แล้วจึง reset\n";
sim('reset');

// ---------- Webhook ----------
$messageId = (string) ($normal['data']['partner_message_id'] ?? '');
if ($messageId === '') {
    echo "หยุด: โหมดปกติไม่ได้ partner_message_id จึงตรวจ webhook ต่อไม่ได้\n";
    finish();
}

/** รัน send-webhook.php แล้วคืน status ของแต่ละครั้งที่ส่ง */
function webhook(string $flags): array
{
    global $sim, $hook, $messageId;
    $out = (string) shell_exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg("{$sim}/send-webhook.php").' '
        .escapeshellarg($messageId).' --url='.escapeshellarg($hook).' '.$flags.' 2>&1');
    preg_match_all('/HTTP (\d{3})/', $out, $m);

    return array_map('intval', $m[1]);
}

$cases = [
    ['ปกติ (delivered)', '', [204]],
    ['ลายมือชื่อผิด', '--bad-signature', [403]],
    ['timestamp เก่า 10 นาที', '--old-timestamp', [403]],
    ['ส่งซ้ำ webhook-id เดิม', '--repeat', [204, 204]],
    ['ไม่มี header webhook-*', '--no-headers', [400]],
    ['timestamp อนาคต 10 นาที', '--future-timestamp', [403]],
    ['หลายลายมือชื่อ มีตัวถูก 1 ตัว', '--multi-signature', [204]],
    ['webhook-id มีจุด (ลงชื่อถูก)', '--dotted-id', [400]],
];
foreach ($cases as [$label, $flags, $want]) {
    $got = webhook($flags);
    $res = [$got[0] ?? 0, [], '', null];
    check('webhook', "{$label} (ได้ ".implode(', ', $got).")", $res, [
        'status' => $want[0],
        'check' => fn () => $got === $want ? null : 'คาด '.implode(', ', $want),
    ]);
}
