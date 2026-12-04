# install.ps1 — ติดตั้ง/ตรวจ/ถอนแพตช์ Lab 20 (เรียก php patch.php) ใช้: .\install.ps1 install|verify|rollback <โฟลเดอร์ Laravel>
# ถ้า PowerShell บล็อกสคริปต์ที่ดาวน์โหลด: ใช้ install.cmd แทน หรือ Unblock-File .\install.ps1 (ไม่ต้องตั้ง Set-ExecutionPolicy ทั้งเครื่อง)
param([Parameter(Mandatory)][ValidateSet('install', 'verify', 'rollback')][string]$Action, [Parameter(Mandatory)][string]$Root)
$php = (Get-Command php -ErrorAction SilentlyContinue).Source
if (-not $php) { throw 'ไม่พบ php ใน PATH: เปิดหน้าต่างใหม่หลังติดตั้ง Herd หรือเรียก php.exe ด้วยพาธเต็ม' }
& $php (Join-Path $PSScriptRoot 'patch.php') $Action $Root
exit $LASTEXITCODE
