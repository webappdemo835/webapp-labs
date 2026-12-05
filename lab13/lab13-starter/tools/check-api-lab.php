<?php

/**
 * ชุด --suite=lab: tasks 5 operation ตามตาราง ก ของ docs/api-contract-v1.md + 405/404 ระดับเซิร์ฟเวอร์
 * ใช้ตัวแปรจาก check-api.php ($base, $users, $json, $problem, $target)
 */

$direct = $target === 'direct';
$t = $base.'/api/v1/tasks';
$memberTask = (int) ($opt['member-task'] ?? 1); // งานที่สมหญิงรับผิดชอบ (ข้อมูลตั้งต้น)
$guestTask = (int) ($opt['guest-task'] ?? 2);
$stamp = date('His').'-'.substr(bin2hex(random_bytes(2)), 0, 3);
$isProblem = fn (int $status) => fn ($j) => (is_array($j) && ($j['status'] ?? null) === $status) ? null : "เนื้อหาไม่มี status: {$status}";
$err = fn (int $status, bool $prism = false, array $headers = []) => [
    'status' => $status, 'type' => $problem, 'prism' => $prism, 'headers' => $headers,
    'check' => $prism ? null : $isProblem($status),
];

echo "ตรวจ {$base} (suite=lab, target={$target})\n";

// ---------- ถูกสัญญา (ถึง Laravel) ----------
check('ถูกสัญญา', 'GET /api/v1/tasks', http('GET', $t, $users['admin'], null, $json), [
    'status' => 200, 'type' => 'application/json',
    'check' => fn ($j) => isset($j['data'], $j['links'], $j['meta']['total']) ? null : 'ไม่มี data/links/meta.total',
]);
check('ถูกสัญญา', 'GET ?status=doing&per_page=1', http('GET', "{$t}?status=doing&per_page=1", $users['admin'], null, $json), [
    'status' => 200, 'type' => 'application/json',
    'check' => fn ($j) => count($j['data'] ?? []) === 1 && ($j['meta']['total'] ?? 0) === 2
        && str_contains((string) ($j['links']['next'] ?? ''), 'status=doing')
        ? null : 'คาด data 1 รายการ, meta.total 2, links.next มี status=doing (เริ่มจากข้อมูลตั้งต้นหรือยัง)',
]);
check('ถูกสัญญา', 'GET /api/v1/tasks/1', http('GET', "{$t}/1", $users['admin'], null, $json), [
    'status' => 200, 'type' => 'application/json',
    'check' => fn ($j) => ($j['data']['id'] ?? null) === 1 && array_key_exists('due_date', $j['data']) ? null : 'data ไม่ครบฟิลด์',
]);

$title = "งานจาก check-api {$stamp}";
$created = http('POST', $t, $users['admin'], json_encode(['project_id' => 1, 'title' => $title, 'due_date' => '2026-12-20'], JSON_UNESCAPED_UNICODE), $json);
check('ถูกสัญญา', 'POST /api/v1/tasks', $created, [
    'status' => 201, 'type' => 'application/json', 'headers' => ['Location' => '/api/v1/tasks/'],
    'check' => fn ($j) => ($j['data']['status'] ?? null) === 'todo' ? null : 'งานใหม่ต้องเป็น todo',
]);
if ($created[0] !== 201) {
    echo "หยุด: สร้างงานไม่สำเร็จ จึงตรวจ PATCH/DELETE ต่อไม่ได้\n";
    finish();
}
$id = (int) basename(parse_url($created[1]['location'], PHP_URL_PATH));
$mine = "{$t}/{$id}"; // ใช้ id จาก Location ไม่เดา id

// ---------- ผิด schema / ความปลอดภัย (proxy: Prism ตอบเอง) ----------
check('ผิด schema', 'GET ไม่ส่ง Basic', http('GET', $t, null, null, $json),
    $err(401, ! $direct, $direct ? ['WWW-Authenticate' => 'Basic realm="'] : []));
check('ผิด schema', 'GET /api/v1/tasks/99999 ไม่ส่ง Basic', http('GET', "{$t}/99999", null, null, $json), $err(401, ! $direct));
check('ผิด schema', 'GET ?per_page=abc', http('GET', "{$t}?per_page=abc", $users['admin'], null, $json), $err(422, ! $direct));
check('ผิด schema', 'GET ?per_page=99', http('GET', "{$t}?per_page=99", $users['admin'], null, $json), $err(422, ! $direct));
check('ผิด schema', 'GET ?status=archived', http('GET', "{$t}?status=archived", $users['admin'], null, $json), $err(422, ! $direct));
check('ผิด schema', 'POST ชื่อยาว 101 ตัวอักษร', http('POST', $t, $users['admin'],
    json_encode(['project_id' => 1, 'title' => str_repeat('ก', 101)]), $json), $err(422, ! $direct));
check('ผิด schema', 'POST ไม่มี title', http('POST', $t, $users['admin'], '{"project_id": 1}', $json), $err(422, ! $direct));
// title ทาง query string ไม่นับ: Form Request ตรวจเฉพาะเนื้อหา JSON (validationData())
check('ผิด schema', 'POST ไม่มี title แต่มี ?title= ใน query', http('POST', "{$t}?title=q-{$stamp}", $users['admin'], '{"project_id": 1}', $json),
    ['check' => $direct ? fn ($j) => ($j['status'] ?? null) === 422 && isset($j['errors']['title'])
        ? null : 'ไม่มี errors.title (query string ถูกนำมาตรวจ)' : null] + $err(422, ! $direct));
check('ผิด schema', 'POST มีฟิลด์ foo', http('POST', $t, $users['admin'],
    json_encode(['project_id' => 1, 'title' => "x {$stamp}", 'foo' => 1]), $json), $err(422, ! $direct));
check('ผิด schema', 'POST มีฟิลด์ status', http('POST', $t, $users['admin'],
    json_encode(['project_id' => 1, 'title' => "y {$stamp}", 'status' => 'done']), $json), $err(422, ! $direct));
check('ผิด schema', 'PATCH status=archived', http('PATCH', $mine, $users['admin'], '{"status": "archived"}', $json), $err(422, ! $direct));
check('ผิด schema', 'PATCH มีฟิลด์ project_id', http('PATCH', $mine, $users['admin'], '{"project_id": 2}', $json), $err(422, ! $direct));
// ปี 0000 ผิด pattern ของ DueDate ในสัญญา (proxy: Prism ตอบเอง) และผิดกฎ 2000–2099 ของ Laravel (direct: errors.due_date)
check('ผิด schema', 'PATCH due_date ปี 0000 (นอกช่วง 2000–2099)', http('PATCH', $mine, $users['admin'], '{"due_date": "0000-01-01"}', $json),
    ['check' => $direct ? fn ($j) => ($j['status'] ?? null) === 422 && isset($j['errors']['due_date'])
        ? null : 'ไม่มี errors.due_date' : null] + $err(422, ! $direct));

// ---------- ผิดสิทธิ์ (ถูก schema, ถึง Laravel) ----------
check('ผิดสิทธิ์', "POST โดย guest", http('POST', $t, $users['guest'],
    json_encode(['project_id' => 1, 'title' => "guest {$stamp}"]), $json), $err(403));
check('ผิดสิทธิ์', "PATCH /tasks/{$guestTask} โดย guest", http('PATCH', "{$t}/{$guestTask}", $users['guest'], '{"title": "แก้โดย guest"}', $json), $err(403));
check('ผิดสิทธิ์', "DELETE /tasks/{$memberTask} โดย member", http('DELETE', "{$t}/{$memberTask}", $users['member'], null, $json), $err(403));

// ---------- ผิดกฎธุรกิจ/ข้อมูล (ถูก schema, ถึง Laravel) ----------
check('ผิดกฎธุรกิจ', 'POST ชื่อซ้ำในโปรเจกต์', http('POST', $t, $users['admin'],
    json_encode(['project_id' => 1, 'title' => $title], JSON_UNESCAPED_UNICODE), $json), [
    'check' => fn ($j) => ($j['status'] ?? null) === 422 && isset($j['errors']['title']) ? null : 'ไม่มี errors.title',
] + $err(422));
check('ผิดกฎธุรกิจ', 'POST project_id ที่ไม่มี', http('POST', $t, $users['admin'],
    json_encode(['project_id' => 999, 'title' => "z {$stamp}"]), $json), $err(422));
check('ผิดกฎธุรกิจ', "PATCH todo → done + ชื่อใหม่", http('PATCH', $mine, $users['admin'],
    json_encode(['status' => 'done', 'title' => "ไม่ควรถูกบันทึก {$stamp}"], JSON_UNESCAPED_UNICODE), $json), $err(409));
check('ถูกสัญญา', 'GET งานเดิม ชื่อไม่เปลี่ยนหลัง 409', http('GET', $mine, $users['admin'], null, $json), [
    'status' => 200, 'type' => 'application/json',
    'check' => fn ($j) => ($j['data']['title'] ?? null) === $title ? null : 'ชื่อถูกบันทึกครึ่งทาง',
]);
check('ผิดกฎธุรกิจ', 'GET /api/v1/tasks/99999', http('GET', "{$t}/99999", $users['admin'], null, $json), $err(404));

// ---------- ถูกสัญญา: แก้และลบงานของตัวเอง ----------
check('ถูกสัญญา', 'PATCH ชื่อเดิมของตัวเอง (ไม่ส่ง due_date)', http('PATCH', $mine, $users['admin'], json_encode(['title' => $title], JSON_UNESCAPED_UNICODE), $json), [
    'status' => 200, 'type' => 'application/json',
    'check' => fn ($j) => ($j['data']['due_date'] ?? null) === '2026-12-20' ? null : 'ไม่ส่ง due_date แต่ค่าเปลี่ยน',
]);
check('ถูกสัญญา', 'PATCH ชื่อเดิม + ?status=doing ใน query', http('PATCH', "{$mine}?status=doing", $users['admin'], json_encode(['title' => $title], JSON_UNESCAPED_UNICODE), $json), [
    'status' => 200, 'type' => 'application/json',
    'check' => fn ($j) => ($j['data']['status'] ?? null) === 'todo' ? null : 'สถานะเปลี่ยนตาม query string (คาด todo เท่าเดิม)',
]);
check('ถูกสัญญา', 'PATCH due_date=null + todo → doing', http('PATCH', $mine, $users['admin'], '{"status": "doing", "due_date": null}', $json), [
    'status' => 200, 'type' => 'application/json',
    'check' => fn ($j) => ($j['data']['status'] ?? null) === 'doing' && array_key_exists('due_date', $j['data'] ?? []) && $j['data']['due_date'] === null ? null : 'สถานะ/กำหนดส่งไม่ตรง',
]);

// ---------- ตรวจตรงเท่านั้น ----------
$directOnly = [
    ['PUT /api/v1/tasks/1', fn () => http('PUT', "{$t}/1", $users['admin'], '{"title": "x"}', $json), $err(405, false, ['Allow' => 'PATCH'])],
    ['GET /api/v1/nothing', fn () => http('GET', "{$base}/api/v1/nothing", $users['admin'], null, $json), $err(404)],
    ['POST JSON ผิดรูป', fn () => http('POST', $t, $users['admin'], '{"title": "ขาดวงเล็บ"', $json), $err(400)],
    ['POST [] (ไม่ใช่ object)', fn () => http('POST', $t, $users['admin'], '[]', $json), $err(400)],
    ['POST Content-Type: text/plain', fn () => http('POST', $t, $users['admin'], 'title=x', ['Content-Type: text/plain', 'Accept: application/json']), $err(415)],
    ['ไม่ส่ง Basic + JSON ผิดรูป', fn () => http('POST', $t, null, '{bad', $json), $err(401)],
    ['admin + id ไม่มี + JSON ผิดรูป', fn () => http('PATCH', "{$t}/99999", $users['admin'], '{bad', $json), $err(404)],
    ['guest + JSON ผิดรูป', fn () => http('POST', $t, $users['guest'], '{bad', $json), $err(400)],
    ['ไม่ส่ง Accept (ยังได้ problem+json)', fn () => http('GET', "{$t}/99999", $users['admin']), $err(404)],
];
foreach ($directOnly as [$label, $send, $expect]) {
    $direct ? check('ตรวจตรงเท่านั้น', $label, $send(), $expect) : skip($label);
}

// ---------- ลบงานของตัวเองเมื่อจบ (DELETE ซ้ำ = 404 แต่สถานะเซิร์ฟเวอร์เท่าเดิม) ----------
check('ถูกสัญญา', "DELETE งานที่สร้าง", http('DELETE', $mine, $users['admin'], null, $json), ['status' => 204]);
check('ผิดกฎธุรกิจ', 'DELETE ซ้ำ', http('DELETE', $mine, $users['admin'], null, $json), $err(404));
