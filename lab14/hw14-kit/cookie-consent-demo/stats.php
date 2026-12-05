<?php

/**
 * "สถิติการใช้หน้าเว็บ" จำลอง (การประมวลผลที่ขึ้นกับความยินยอม) — ถูกเรียกจาก stats.js ซึ่งโหลดเฉพาะเมื่อ accepted
 * ด่านฝั่งเซิร์ฟเวอร์ซ้ำอีกชั้น: ไม่ได้ยอมรับ → 403 ไม่บันทึก ไม่ตั้งคุกกี้ (กันสคริปต์ค้างใน cache หรือเรียกตรง)
 */
require __DIR__.'/bootstrap.php';

header('Content-Type: application/json; charset=UTF-8');
if (consent_state() !== 'accepted') {
    http_response_code(403);
    exit(json_encode(['recorded' => false, 'reason' => 'ไม่มีความยินยอม'], JSON_UNESCAPED_UNICODE));
}
$sid = $_COOKIE[STATS_COOKIE] ?? '';
if (! preg_match('/^[a-f0-9]{16}$/', $sid)) {
    $sid = bin2hex(random_bytes(8));
}
set_cookie(STATS_COOKIE, $sid, STATS_DAYS);   // คุกกี้ไม่จำเป็น: ตั้งที่นี่ที่เดียว
$page = substr((string) ($_GET['page'] ?? ''), 0, 100);
append_log('stats-log.jsonl', ['stats_id' => $sid, 'page' => $page, 'time' => date('c')]);
echo json_encode(['recorded' => true]);
