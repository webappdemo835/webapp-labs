# check-lab20.ps1 - preflight ของ Lab 20 (Windows PowerShell): เครื่องมือ, ส่วนขยาย PHP, พอร์ตทั้ง 8, เทสต์เดิมก่อนแพตช์
# ใช้: powershell -NoProfile -File .\check-lab20.ps1 [-Laravel C:\path\taskboard14] [-Php php]   (ไม่ต้องแอดมิน ไม่แก้ execution policy)
param([string]$Laravel = '', [string]$Php = 'php')
$script:fail = 0
function Ok($m)  { Write-Output "PASS  $m" }
function Warn($m) { Write-Output "WARN  $m" }
function Bad($m) { Write-Output "FAIL  $m"; $script:fail = 1 }
function Ge($a, $b) { try { [version]($a -replace '[^\d\.].*$','') -ge [version]$b } catch { $false } }
$phpCmd = Get-Command $Php -ErrorAction SilentlyContinue
if ($phpCmd) {
  $v = & $Php -r 'echo PHP_VERSION;'
  if (Ge $v '8.3') { Ok "php $v (Laravel 13 ต้อง >= 8.3)" } else { Bad "php $v ต่ำกว่า 8.3" }
  $mods = (& $Php -m) -join ','
  foreach ($e in 'pdo_pgsql','mbstring','openssl') { if ($mods -match "(^|,)$e(,|$)") { Ok "php ส่วนขยาย $e" } else { Bad "php ไม่มีส่วนขยาย $e" } }
  # sockets ไม่บังคับ: Reverb รันได้โดยไม่มี (วัดบน WSL php84 ไม่มี sockets: reverb:start /up = 200) — แจ้งเตือนเฉยๆ
  if ($mods -match '(^|,)sockets(,|$)') { Ok "php ส่วนขยาย sockets" } else { Warn "php ไม่มีส่วนขยาย sockets (ไม่บังคับ — Reverb ทำงานได้; ถ้า reverb:start ล้มจึงใช้ PHP ของผู้สอน)" }
} else { Bad "ไม่พบ $Php ใน PATH (เปิดหน้าต่างใหม่หลังติดตั้ง Herd หรือใช้พาธเต็ม)" }
if ((Get-Command composer -ErrorAction SilentlyContinue) -or (Test-Path "$env:USERPROFILE\.config\herd\bin\composer.phar")) { Ok 'composer' } else { Bad 'ไม่พบ composer' }
$node = Get-Command node -ErrorAction SilentlyContinue
if ($node) { $nv = (& node -v).TrimStart('v'); if (Ge $nv '22.12') { Ok "node $nv (laravel-echo ต้อง >= 22.12 หรือ ^20.19)" } else { Bad "node $nv ต่ำเกินไป" } } else { Bad 'ไม่พบ node' }
if (Get-Command npm.cmd -ErrorAction SilentlyContinue) { Ok "npm.cmd $(& npm.cmd -v)" } else { Bad 'ไม่พบ npm.cmd' }
$pv = ''; try { $pv = (& python -V 2>&1 | Out-String).Trim() } catch { }
if ($pv -match '^Python (\d+\.\d+)') { if (Ge $Matches[1] '3.11') { Ok "$pv (FastAPI ต้อง 3.11–3.15; ใช้ venv ของบท Python)" } else { Bad "$pv ต่ำกว่า 3.11" } } else { Bad 'ไม่พบ Python จริง (ตัวลัด Microsoft Store ไม่นับ): ใช้ python.exe ใน venv ของบท Python' }
Write-Output '--- พอร์ตของ Lab (8000 Laravel, 8090 Reverb, 5173 Vite, 8030 FastAPI, 3000 Express, 4173, 8097, 8095)'
foreach ($p in 8000,8090,5173,8030,3000,4173,8097,8095) {
  $c = Get-NetTCPConnection -LocalPort $p -State Listen -ErrorAction SilentlyContinue | Select-Object -First 1
  if (-not $c) { Ok "พอร์ต $p ว่าง" } else {
    $pr = Get-Process -Id $c.OwningProcess -ErrorAction SilentlyContinue
    Bad "พอร์ต $p ไม่ว่าง (PID $($c.OwningProcess) $($pr.ProcessName)) - โปรเซสค้างจากคาบก่อน? หยุดด้วย node lab20-ctl.mjs stop <บริการ> หรือ taskkill /PID <PID ราก> /T /F (ห้าม taskkill /IM)"
  }
}
if ($Laravel) {
  Write-Output '--- php artisan test (ก่อนแพตช์ ต้องผ่านทั้งหมด)'
  Push-Location $Laravel; $out = & $Php artisan test 2>&1; $code = $LASTEXITCODE; Pop-Location
  $out | Select-String 'Tests:|FAIL' | ForEach-Object { $_.Line -replace "`e\[[0-9;]*m",'' }
  if ($code -eq 0) { Ok 'php artisan test' } else { Bad 'php artisan test ไม่ผ่าน' }
}
if ($script:fail -eq 0) { Write-Output 'CHECK-LAB20 OK'; exit 0 } else { Write-Output 'CHECK-LAB20 FAILED'; exit 1 }
