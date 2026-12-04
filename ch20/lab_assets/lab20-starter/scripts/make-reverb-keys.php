<?php
// make-reverb-keys.php — สร้าง REVERB_APP_KEY / REVERB_APP_SECRET แบบสุ่มลง .env ของแอป Laravel (ขั้น 3: ต้องทำ "ก่อน" install:broadcasting)
// ใช้: php make-reverb-keys.php <โฟลเดอร์ Laravel>      ทำงานเหมือนกันบน Windows (Herd php) และ WSL
// ค่าเดิมที่ไม่ว่างจะไม่ถูกเขียนทับ; ห้าม commit .env และห้ามใส่ค่าเหล่านี้ในตัวแปร VITE_* (ยกเว้น KEY ซึ่งเป็นค่าสาธารณะ)
$root = rtrim($argv[1] ?? '', '/\\');
if ($root === '' || !is_file("$root/.env")) { fwrite(STDERR, "usage: php make-reverb-keys.php <laravel-root>  (ต้องมี .env)\n"); exit(1); }
$raw = file_get_contents("$root/.env");
// ทำทั้งไฟล์ให้ใช้ขึ้นบรรทัดแบบของระบบ (PHP_EOL): `reverb:install` ตรวจตัวแปรเดิมด้วย PHP_EOL.ชื่อตัวแปร — บน Windows (CRLF) ถ้า .env เป็น LF มันจะไม่เจอ แล้วต่อบล็อก REVERB_* ซ้ำ (ตัวหลังชนะ: คีย์/พอร์ต 8080 ผิด)
$eol = PHP_EOL;
$lines = preg_split('/\r?\n/', $raw);
foreach (['REVERB_APP_KEY' => 10, 'REVERB_APP_SECRET' => 16] as $k => $bytes) {
    $found = false;
    foreach ($lines as $i => $l) {
        if (strpos($l, "$k=") === 0) { $found = true; if (trim(substr($l, strlen($k) + 1)) === '') $lines[$i] = "$k=" . bin2hex(random_bytes($bytes)); }
    }
    if (!$found) { while ($lines && end($lines) === '') array_pop($lines); $lines[] = "$k=" . bin2hex(random_bytes($bytes)); $lines[] = ''; }
}
file_put_contents("$root/.env", implode($eol, $lines));
echo "REVERB_APP_KEY และ REVERB_APP_SECRET พร้อมใน .env (ไม่แสดงค่า)\n";
