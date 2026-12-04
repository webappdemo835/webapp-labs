<#
 start-public.ps1 — เปิด URL สาธารณะชั่วคราว (Quick Tunnel) แบบ fail-closed (R3-B02)
 ลำดับ: (1) ปิดประตู nginx (503) (2) preflight: config.yml ของ cloudflared, เจ้าของพอร์ต 8080/8086, ขาออก 7844
        (3) ด่านความปลอดภัยฉบับเต็ม "ก่อนมี tunnel" (ข้อที่ไม่ขึ้นกับชื่อโฮสต์ รวมข้อ 9) — ล้ม = ไม่เริ่ม tunnel เลย
        (4) เริ่ม tunnel (ประตูยังปิด = ผู้ใช้ภายนอกได้ 503) เก็บ PID รอชื่อ trycloudflare.com
        (5) ตั้ง hostname (APP_URL/SANCTUM_STATEFUL_DOMAINS/SESSION_SECURE_COOKIE) (6) ด่านฉบับเต็มครบ 9 ข้อที่พอร์ตตรวจ 8086 พร้อม Host ของ tunnel
        (7) เปิดประตู (8) ตรวจซ้ำผ่าน tunnel จริง (ล็อกอิน + CRUD, /.env = 404, ไม่ล็อกอิน = 401) (9) พิมพ์ URL + PID
 ล้มขั้นใด: ปิด tunnel ด้วย PID, ปิดประตู, คืนค่า .env แล้วออกด้วยรหัส 1. ปิดตอนจบ: Stop-Process -Id <PID> (หรือ -Stop)
 ไม่แก้ไฟร์วอลล์/listen_addresses/นโยบายใด ๆ ของ Windows — ถ้าด่านข้อ 9 ล้ม ให้เจ้าของเครื่อง/IT แก้เอง
 ใช้: powershell -NoProfile -File start-public.ps1 -ProjectDir /home/<ผู้ใช้>/webapp/deploy   (พาธเต็มใน Linux) -Cloudflared C:\tools\cloudflared.exe [-Distro Ubuntu] [-WslUser <ชื่อ>] [-Matrix authz.json]
#>
param(
  [Parameter(Mandatory)][string]$ProjectDir,        # พาธ Linux ของโฟลเดอร์ deploy (Compose)
  [Parameter(Mandatory)][string]$Cloudflared,       # พาธ Windows ของ cloudflared.exe
  [string]$WslUser = '', [string]$Distro = '',
  [string]$Matrix = 'tools/taskboard.authz.json', [string]$WebDir = '',
  [string]$LogDir = "$env:USERPROFILE\webapp-public", [switch]$Stop)
$ErrorActionPreference = 'Stop'
New-Item -ItemType Directory -Force -Path $LogDir | Out-Null
$PidFile = Join-Path $LogDir 'tunnel.pid'; $TunLog = Join-Path $LogDir 'tunnel.log'
$wslArgs = @(); if ($Distro) { $wslArgs += @('-d', $Distro) }; if ($WslUser) { $wslArgs += @('-u', $WslUser) }
function W([string]$cmd) { $ErrorActionPreference = 'Continue'; $o = & wsl.exe @wslArgs -e bash -lc $cmd 2>&1 | ForEach-Object { "$_" }; $script:wslExit = $LASTEXITCODE; $o }
$PidWsl = (& wsl.exe @wslArgs -e wslpath -u $PidFile 2>&1 | Select-Object -First 1)
function Hook([string]$a) { W "cd '$ProjectDir' && tools/public-hooks.sh '$ProjectDir' $a" }
function StopTunnel { if (Test-Path $PidFile) { $p = [int](Get-Content $PidFile -Raw).Trim(); Stop-Process -Id $p -ErrorAction SilentlyContinue; Remove-Item $PidFile -ErrorAction SilentlyContinue; Write-Host "ปิด tunnel PID=$p แล้ว" } }
function Fail([string]$msg) { Write-Host "หยุด (fail-closed): $msg" -ForegroundColor Red; StopTunnel; Hook 'close' | Out-Null; Hook 'restore' | Out-Null; exit 1 }
function Gate([string]$items, [string]$hostName) {
  $h = ''; if ($hostName) { $h = "--public-host $hostName" }
  $cmd = "cd '$ProjectDir' && tools/security-gate.sh --profile compose --dir '$ProjectDir' --check-url http://127.0.0.1:8086 $h --matrix '$Matrix' --items $items --web-dir '$WebDir' --pidfile '$PidWsl' --cloudflared '$Cloudflared'"
  $o = W $cmd; $o | ForEach-Object { Write-Host $_ }; return ($script:wslExit -eq 0)
}
if ($Stop) { StopTunnel; Hook 'close' | Out-Null; Hook 'restore' | Out-Null; exit 0 }
# (1) ปิดประตูก่อนทำอย่างอื่น
Write-Host '== (1) ปิดประตู'; Hook 'close' | ForEach-Object { Write-Host $_ }
# (2) preflight
Write-Host '== (2) preflight'
foreach ($f in @("$env:USERPROFILE\.cloudflared\config.yml", "$env:USERPROFILE\.cloudflared\config.yaml", 'C:\etc\cloudflared\config.yml')) {
  if (Test-Path $f) { Fail "พบ $f — config เดิมของ cloudflared ทำให้ Quick Tunnel ทำงานผิด (ไม่ลบไฟล์ของผู้ใช้ — ย้ายออกเองชั่วคราวหรือใช้ทางสำรอง HTTPS ในเครื่อง)" } }
if (-not (Test-Path $Cloudflared)) { Fail "ไม่พบ $Cloudflared" }
if (Test-Path $PidFile) { Fail "มี tunnel ค้างจากรอบก่อน (PID file $PidFile) — ใช้ -Stop ก่อน" }
Hook 'enable-check' | ForEach-Object { Write-Host $_ }
Hook 'ports' | ForEach-Object { Write-Host $_ }
if ($script:wslExit -ne 0) { Fail 'เจ้าของพอร์ต 8080/8086 ไม่ใช่ web ของโปรเจกต์นี้' }
if (-not (Test-NetConnection -ComputerName region1.v2.argotunnel.com -Port 7844 -WarningAction SilentlyContinue).TcpTestSucceeded) { Fail 'ขาออก 7844/TCP ถูกกรอง — ใช้หลักฐานเทียบเท่า (HTTPS ในเครื่อง)' }
# (3) ด่านก่อนมี tunnel: ข้อที่ไม่ขึ้นกับ hostname (ข้อ 9 อยู่ในนี้ — ล้มแล้วไม่เริ่ม tunnel เลย)
Write-Host '== (3) ด่านก่อนเปิด tunnel (ข้อ 1,2,5,6,7,9)'
if (-not (Gate '1,2,5,6,7,9' '')) { Fail 'ด่านก่อนเปิด tunnel ไม่ผ่าน' }
# (4) เริ่ม tunnel ขณะประตูปิด
Write-Host '== (4) เริ่ม tunnel (ประตูปิด)'
Remove-Item $TunLog -ErrorAction SilentlyContinue
$proc = Start-Process -FilePath $Cloudflared -ArgumentList 'tunnel', '--url', 'http://127.0.0.1:8080', '--no-autoupdate', '--logfile', $TunLog -WindowStyle Hidden -PassThru
Set-Content -Path $PidFile -Value $proc.Id
$hostName = $null
for ($i = 0; $i -lt 30 -and -not $hostName; $i++) { Start-Sleep 2; if (Test-Path $TunLog) { $m = Select-String -Path $TunLog -Pattern '[a-z0-9-]+\.trycloudflare\.com' | Select-Object -First 1; if ($m) { $hostName = $m.Matches[0].Value } } }
if (-not $hostName) { Fail 'ไม่ได้ชื่อ tunnel (ถ้าเห็น 429 รอ 1-2 นาที)' }
# (5) hostname  (6) ด่านฉบับเต็ม
Write-Host '== (5) ตั้ง hostname + (6) ด่านฉบับเต็ม 9 ข้อ'
Hook "set-host $hostName" | ForEach-Object { Write-Host $_ }
if (-not (Gate '1,2,3,4,5,6,7,8,9' $hostName)) { Fail 'ด่านฉบับเต็มไม่ผ่าน' }
# (7) เปิดประตู (8) ตรวจซ้ำผ่าน tunnel
Write-Host '== (7) เปิดประตู'; Start-Sleep 30; Hook 'open' | ForEach-Object { Write-Host $_ }
Write-Host '== (8) ตรวจซ้ำผ่าน tunnel จริง'
$u = "https://$hostName"
try {
  $up = (Invoke-WebRequest "$u/up" -UseBasicParsing).StatusCode
  $env404 = try { (Invoke-WebRequest "$u/.env" -UseBasicParsing).StatusCode } catch { [int]$_.Exception.Response.StatusCode }
  $api401 = try { (Invoke-WebRequest "$u/api/v1/tasks" -UseBasicParsing -Headers @{Accept='application/json'}).StatusCode } catch { [int]$_.Exception.Response.StatusCode }
} catch { Fail "ตรวจผ่าน tunnel ไม่ได้: $($_.Exception.Message)" }
Write-Host "/up=$up (ต้อง 200) /.env=$env404 (ต้อง 404) /api/v1/tasks ไม่ล็อกอิน=$api401 (ต้อง 401)"
if ($up -ne 200 -or $env404 -ne 404 -or $api401 -ne 401) { Fail 'ผลตรวจผ่าน tunnel ไม่ตรง' }
$flow = W "cd '$ProjectDir' && python3 tools/crud_flow.py '$u' public"
$flow | ForEach-Object { Write-Host $_ }
if ($script:wslExit -ne 0) { Fail 'ล็อกอิน/CRUD ผ่าน tunnel ไม่ผ่าน' }
# (9)
Write-Host "== (9) พร้อมใช้ URL = $u  PID=$($proc.Id)   ปิดทันทีเมื่อจบ: powershell -File start-public.ps1 -ProjectDir '$ProjectDir' -Cloudflared '$Cloudflared' -Stop"
