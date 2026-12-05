<?php

/** รับตัวเลือกจากแบนเนอร์/หน้าตั้งค่า (POST เท่านั้น) → ตั้งคุกกี้จำเป็น cc_consent + บันทึกการยินยอม แล้ว redirect กลับ */
require __DIR__.'/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('ใช้ POST เท่านั้น');
}
$choice = $_POST['choice'] ?? '';
if (! in_array($choice, ['accepted', 'rejected', 'withdrawn'], true)) {
    http_response_code(422);
    exit('ตัวเลือกไม่ถูกต้อง');
}
$id = consent_id();
set_cookie(CONSENT_COOKIE, $id.'|'.POLICY_VERSION.'|'.$choice, CONSENT_DAYS);
if ($choice !== 'accepted') {
    delete_cookie(STATS_COOKIE);   // ปฏิเสธ/ถอน: ลบคุกกี้ไม่จำเป็นที่อาจมีอยู่
}
// บันทึกการยินยอม: รหัสสุ่มของเบราว์เซอร์นี้ รุ่นนโยบาย ตัวเลือก เวลา (ไม่เก็บ IP/ชื่อ — ไม่จำเป็นต่อการพิสูจน์ตัวเลือก)
append_log('consent-log.jsonl', ['consent_id' => $id, 'policy_version' => POLICY_VERSION, 'choice' => $choice, 'time' => date('c')]);

$back = $_POST['back'] ?? '/';
if (! is_string($back) || ! str_starts_with($back, '/') || str_starts_with($back, '//')) {
    $back = '/';   // กัน open redirect: กลับได้เฉพาะพาธในเว็บนี้
}
header('Location: '.$back, true, 303);
