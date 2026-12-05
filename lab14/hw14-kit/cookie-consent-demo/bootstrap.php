<?php

/**
 * cookie-consent-demo — ตัวอย่างสอน Cookie Consent แบบ opt-in (ชุด hw14-kit, การบ้าน 14 ส่วน C ตารางตรวจ S0–S4)
 * ไม่ใช่ส่วนของโครงงาน และไม่ใช่แบบที่กฎหมายบังคับหน้าตาเดียว — แสดงหลักการ: คุกกี้จำเป็นทำงานก่อนยินยอม,
 * คุกกี้ไม่จำเป็นตั้งหลังกดยอมรับเท่านั้น, ปุ่มยอมรับ/ปฏิเสธเด่นเท่ากัน, ถอนได้จากลิงก์ท้ายหน้า, บันทึกการยินยอม (รุ่นนโยบาย ตัวเลือก เวลา)
 * รัน:  php -S 127.0.0.1:8001   (ในโฟลเดอร์นี้) แล้วเปิด http://127.0.0.1:8001/
 *
 * คุกกี้ (ตรงกับตารางในหน้า /cookies.php และ docs/cookie-inventory.md):
 *   cc_consent    จำเป็น      จำตัวเลือกยินยอม/ปฏิเสธ/ถอน ไม่ให้ถามซ้ำทุกหน้า — ค่า = รหัสสุ่ม|รุ่นนโยบาย|ตัวเลือก (ไม่มีข้อมูลระบุตัว)
 *   demo_stats_id ไม่จำเป็น   รหัสสุ่มของ "สถิติการใช้หน้าเว็บ" (จำลอง analytics) — ตั้งโดย stats.php หลังยอมรับเท่านั้น
 * ข้อมูลฝั่งเซิร์ฟเวอร์ (โฟลเดอร์ data/ ไม่ commit): consent-log.jsonl = บันทึกการยินยอม, stats-log.jsonl = สถิติที่เก็บเมื่อยินยอม
 */

const POLICY_VERSION = 'v1.0';           // เปลี่ยนรุ่น → ตัวเลือกเดิมไม่นับ แบนเนอร์ขึ้นถามใหม่
const CONSENT_COOKIE = 'cc_consent';
const STATS_COOKIE = 'demo_stats_id';
const CONSENT_DAYS = 180;
const STATS_DAYS = 30;
const DATA_DIR = __DIR__.'/data';

/** ตัวเลือกปัจจุบันของรุ่นนโยบายนี้: accepted | rejected | withdrawn | null (ยังไม่เลือก) */
function consent_state(): ?string
{
    $parts = explode('|', $_COOKIE[CONSENT_COOKIE] ?? '');
    if (count($parts) !== 3 || $parts[1] !== POLICY_VERSION || ! in_array($parts[2], ['accepted', 'rejected', 'withdrawn'], true)) {
        return null;
    }

    return $parts[2];
}

function consent_id(): string
{
    $parts = explode('|', $_COOKIE[CONSENT_COOKIE] ?? '');

    return preg_match('/^[a-f0-9]{16}$/', $parts[0] ?? '') ? $parts[0] : bin2hex(random_bytes(8));
}

function set_cookie(string $name, string $value, int $days): void
{
    setcookie($name, $value, ['expires' => time() + $days * 86400, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
}

function delete_cookie(string $name): void
{
    setcookie($name, '', ['expires' => time() - 3600, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
}

/** ต่อท้ายไฟล์ JSON Lines ใน data/ */
function append_log(string $file, array $row): void
{
    if (! is_dir(DATA_DIR)) {
        mkdir(DATA_DIR, 0775, true);
    }
    file_put_contents(DATA_DIR.'/'.$file, json_encode($row, JSON_UNESCAPED_UNICODE)."\n", FILE_APPEND | LOCK_EX);
}

function e(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

/** ส่วนหัว + แบนเนอร์ (เมื่อยังไม่เลือก) — สคริปต์สถิติโหลดเฉพาะเมื่อ accepted */
function page_start(string $title): void
{
    $state = consent_state();
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html lang="th"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>'.e($title).' — ร้านหนังสือตัวอย่าง</title><link rel="stylesheet" href="/style.css">';
    if ($state === 'accepted') {
        echo '<script src="/stats.js" defer></script>';   // การประมวลผลที่ขึ้นกับความยินยอม — ไม่มีแท็กนี้ก่อนยอมรับหรือหลังถอน
    }
    echo '</head><body><header><a href="/">หน้าแรก</a> · <a href="/page2.php">หนังสือแนะนำ</a> · <a href="/cookies.php">นโยบายคุกกี้</a></header><main>';
    if ($state === null) {
        echo '<section class="banner" aria-label="การตั้งค่าคุกกี้"><p>เว็บนี้ใช้คุกกี้ที่จำเป็นเพื่อจำตัวเลือกของคุณ และขอใช้คุกกี้สถิติการใช้หน้าเว็บ (ไม่จำเป็น) '
            .'เพื่อปรับปรุงเนื้อหา — คุกกี้สถิติจะตั้งเมื่อคุณกดยอมรับเท่านั้น ถอนได้ทุกเมื่อจากลิงก์ท้ายหน้า '
            .'(<a href="/cookies.php">รายละเอียด</a>, นโยบายรุ่น '.POLICY_VERSION.')</p>'
            .'<form method="post" action="/consent.php" class="choices">'
            .'<input type="hidden" name="back" value="'.e($_SERVER['REQUEST_URI'] ?? '/').'">'
            .'<button type="submit" name="choice" value="accepted" class="choice">ยอมรับคุกกี้สถิติ</button>'
            .'<button type="submit" name="choice" value="rejected" class="choice">ปฏิเสธคุกกี้สถิติ</button>'
            .'</form></section>';
    }
}

function page_end(): void
{
    $state = consent_state() ?? 'ยังไม่เลือก';
    echo '</main><footer>สถานะความยินยอม: <span id="consent-state">'.e($state).'</span> (นโยบายรุ่น '.POLICY_VERSION.') · '
        .'<a href="/cookies.php#settings">ตั้งค่าคุกกี้ / ถอนความยินยอม</a></footer></body></html>';
}
