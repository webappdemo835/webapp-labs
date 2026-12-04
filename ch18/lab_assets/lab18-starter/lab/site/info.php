<?php
// ผู้ใช้ที่รันโปรเซส PHP-FPM จริง = uid ที่มีผล (euid) ของโปรเซสนี้ ไม่ใช่เจ้าของไฟล์สคริปต์ (get_current_user() ให้เจ้าของไฟล์)
header("Content-Type: application/json");
$euid = function_exists('posix_geteuid') ? posix_geteuid()
    : (preg_match('/^Uid:\s+\d+\s+(\d+)/m', (string) @file_get_contents('/proc/self/status'), $m) ? (int) $m[1] : -1);
$name = null;
foreach (@file('/etc/passwd') ?: [] as $line) { $f = explode(':', $line); if (isset($f[2]) && (int) $f[2] === $euid) { $name = $f[0]; break; } }
echo json_encode(["sapi" => php_sapi_name(), "user" => $name ?? "uid$euid", "php" => PHP_VERSION]);
