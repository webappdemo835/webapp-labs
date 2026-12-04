<#
 start-public.ps1 — เปิด URL สาธารณะชั่วคราว (Quick Tunnel) แบบ fail-closed (R3-B02)
 ลำดับ: (1) ปิดประตู nginx (503) (2) preflight: config.yml ของ cloudflared, เจ้าของพอร์ต 8080/8086, ขาออก 7844
        (3) ด่านความปลอดภัยฉบับเต็ม "ก่อนมี tunnel" (ข้อที่ไม่ขึ้นกับชื่อโฮสต์ รวมข้อ 9) — ล้ม = ไม่เริ่ม tunnel เลย
        (4) เริ่ม tunnel (ประตูยังปิด = ผู้ใช้ภายนอกได้ 503) เก็บ PID รอชื่อ trycloudflare.com
        (5) ตั้ง hostname (APP_URL/SANCTUM_STATEFUL_DOMAINS/SESSION_SECURE_COOKIE) (6) ด่านฉบับเต็มครบ 9 ข้อ: ข้อ 3/4/8 ยิงผ่าน https://<tunnel> จริง (ประตูยังปิดต่อคนทั่วไป ผ่านด้วยโทเค็นตรวจสุ่ม), ข้อ 7 ยอมรับ tunnel ตัวเดียว = PID+เวลาเริ่มที่เพิ่งเริ่ม, ข้ออื่นที่พอร์ตตรวจ 8086; (6b) ตรวจซ้ำก่อนเปิด
        (7) เปิดประตู (8) ตรวจซ้ำผ่าน tunnel จริง (ล็อกอิน + CRUD, /.env = 404, ไม่ล็อกอิน = 401) (9) พิมพ์ URL + PID
 ล้มขั้นใด: ปิด tunnel ด้วย PID, ปิดประตู, คืนค่า .env แล้วออกด้วยรหัส 1. ปิดตอนจบ: Stop-Process -Id <PID> (หรือ -Stop)
 ไม่แก้ไฟร์วอลล์/listen_addresses/นโยบายใด ๆ ของ Windows — ถ้าด่านข้อ 9 ล้ม ให้เจ้าของเครื่องแก้เอง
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
$StopFlag = Join-Path $LogDir 'stop.flag'; $PidFile = Join-Path $LogDir 'tunnel.pid'; $TunLog = Join-Path $LogDir 'tunnel.log'
$wslArgs = @(); if ($Distro) { $wslArgs += @('-d', $Distro) }; if ($WslUser) { $wslArgs += @('-u', $WslUser) }
function W([string]$cmd) { $ErrorActionPreference = 'Continue'; $o = & wsl.exe @wslArgs -e bash -lc $cmd 2>&1 | ForEach-Object { "$_" }; $script:wslExit = $LASTEXITCODE; $o }
$PidWsl = (& wsl.exe @wslArgs -e wslpath -u $PidFile 2>&1 | Select-Object -First 1)
function Hook([string]$a) { W "cd '$ProjectDir' && tools/public-hooks.sh '$ProjectDir' $a" }
$script:proc = $null
# ปิด tunnel ด้วย PID (ของเราเอง + PID file) และ "ยืนยัน" ว่าตายแล้ว; คืน $true เมื่อไม่มีโปรเซสเหลือ; ไม่แตะโปรเซสที่ชื่อไม่ใช่ cloudflared (กัน PID ถูกใช้ซ้ำ)
function StopTunnel {
  $ids = @(); if ($script:proc) { $ids += $script:proc.Id }
  if (Test-Path $PidFile) { $x = (Get-Content $PidFile -Raw).Trim(); if ($x -match '^\d+$') { $ids += [int]$x } }
  $ok = $true
  foreach ($p in ($ids | Select-Object -Unique)) {
    $gp = Get-Process -Id $p -ErrorAction SilentlyContinue
    if ($gp -and $gp.ProcessName -eq 'cloudflared') {
      Stop-Process -Id $p -Force -ErrorAction SilentlyContinue
      for ($i = 0; $i -lt 10 -and (Get-Process -Id $p -ErrorAction SilentlyContinue); $i++) { Start-Sleep -Milliseconds 500 }
      if (Get-Process -Id $p -ErrorAction SilentlyContinue) { $ok = $false; Write-Host "ปิด tunnel PID=$p ไม่สำเร็จ" -ForegroundColor Red } else { Write-Host "ปิด tunnel PID=$p แล้ว" }
    }
  }
  if ($ok) { Remove-Item $PidFile -ErrorAction SilentlyContinue }
  return $ok
}
# มีโปรเซส tunnel ที่รู้จักเหลืออยู่ในเครื่องไหม (รวมของคนอื่น); อ่านรายการไม่ได้ = ถือว่ามี (กันเปิดประตูโดยไม่รู้)
function AnyTunnel {
  try {
    $n = @(Get-Process -ErrorAction Stop | Where-Object { $_.ProcessName -match '^(cloudflared|ngrok|frpc|localtunnel|lt|zrok|pinggy|bore|telebit|loophole)$' })
    if ($n.Count -gt 0) { return $true }
    # ขอบเขตเดียวกับข้อ 7: ฝั่ง WSL ด้วย — fail-closed: ps ล้ม/อ่านรายการไม่ได้/ว่าง/wsl.exe ล้ม/ผลไม่ใช่เลขจำนวนเต็ม ≥ 0 = ถือว่ามี tunnel
    $l = @(W 'ps -eo comm= 2>/dev/null | awk ''{t++} /^(cloudflared|ngrok|frpc|localtunnel|lt|zrok|pinggy|bore|telebit|loophole)$/{n++} END{print (t>0 ? n+0 : -1)}''; [ ${PIPESTATUS[0]} = 0 ] || echo -1; true')
    $last = if ($l.Count -gt 0) { "$($l[-1])".Trim() } else { '' }
    if ($script:wslExit -ne 0 -or $last -notmatch '^\d+$') { Write-Host 'อ่านรายการโปรเซสฝั่ง Linux (WSL) ไม่ได้ -> ถือว่าอาจยังมี tunnel อยู่ (ไม่เปิด nginx/ไม่คืนค่า local)' -ForegroundColor Red; return $true }
    return ([int]$last -gt 0)
  } catch { Write-Host 'อ่านรายการโปรเซสไม่ได้ -> ถือว่าอาจยังมี tunnel อยู่' -ForegroundColor Red; return $true }
}
# ปิดประตูให้ได้จริง: close ล้ม -> หยุดคอนเทนเนอร์ web (emergency-stop)
function CloseDoor { Hook 'close' | Out-Null; if ($script:wslExit -ne 0) { Write-Host 'ปิดประตูด้วย nginx ไม่สำเร็จ -> หยุดคอนเทนเนอร์ web' -ForegroundColor Red; Hook 'emergency-stop' | Out-Null; return ($script:wslExit -eq 0) }; return $true }
# ล้มขั้นใด: ปิดประตูก่อน -> ปิด tunnel และยืนยันว่าตาย -> คืนค่า local (restore เปิดประตูเฉพาะ local) "เฉพาะเมื่อยืนยันแล้วว่า tunnel ตาย"; ถ้ายืนยันไม่ได้ ประตูค้างปิดไว้
function Fail([string]$msg) {
  Write-Host "หยุด (fail-closed): $msg" -ForegroundColor Red
  $closed = CloseDoor
  $dead = StopTunnel
  if ($dead -and -not (AnyTunnel) -and $closed) {
    Hook 'restore' | Out-Null
    if ($script:wslExit -ne 0) { Write-Host 'คืนค่า local ไม่สำเร็จ — ตรวจเอง (ประตูอยู่ในสภาพปิด)' -ForegroundColor Red }
  } else { Write-Host 'ยืนยันไม่ได้ว่าไม่มี tunnel เหลือ/ปิดประตูได้ -> ประตูยังปิดไว้ ไม่คืนค่า local; จัดการ tunnel ที่เหลือเองแล้วรัน -Stop' -ForegroundColor Red }
  exit 1
}
function Gate([string]$items, [string]$hostName, [int]$ownPid = 0, [string]$ownStart = '') {
  $h = ''; if ($hostName) { $h = "--public-host $hostName" }
  # ขั้น (6) (มี tunnel รันอยู่): ข้อ 7 ยอมรับเฉพาะ tunnel ของเรา (PID + เวลาเริ่ม); ข้อ 3/4/8 ยิงผ่าน https://<tunnel> จริงด้วยโทเค็นตรวจของประตู
  $x = ''; if ($ownPid -gt 0) { $x = "--own-tunnel-pid $ownPid --own-tunnel-start $ownStart --public-url https://$hostName --probe-file '$ProjectDir/.gate_probe'" }
  $cmd = "cd '$ProjectDir' && tools/security-gate.sh --profile compose --dir '$ProjectDir' --check-url http://127.0.0.1:8086 $h $x --matrix '$Matrix' --items $items --web-dir '$WebDir' --pidfile '$PidWsl' --cloudflared '$Cloudflared'"
  $o = W $cmd; $o | ForEach-Object { Write-Host $_ }; return ($script:wslExit -eq 0)
}
if ($Stop) {
  # สวิตช์ปิดต้องใช้ได้เสมอ: ถ้ามีตัวเปิดกำลังรัน (ถือ mutex) ปิดประตู+tunnel ให้ แล้วปล่อยตัวเปิดนั้นล้มเองตามกติกา fail-closed ไม่คืนค่า local ซ้อนกัน
  # เขียนธงเสมอ และก่อนขอ mutex: ตัวเปิดที่เริ่มก่อนคำสั่งนี้ (แม้ยังไม่ได้ mutex) เห็นธงที่ใหม่กว่าเวลาเริ่มของตัวเองแล้วยกเลิกเอง; ตัวเปิดที่เริ่มหลังคำสั่งนี้ไม่นับธง
  Set-Content -Path $StopFlag -Value "$([DateTime]::UtcNow.Ticks) $([guid]::NewGuid())"
  $smtx = New-Object System.Threading.Mutex($false, 'Global\webapp-start-public'); $have = $smtx.WaitOne(0)
  $closed = CloseDoor; $dead = StopTunnel
  if ($have -and $dead -and $closed -and -not (AnyTunnel)) { Hook 'restore' | Out-Null; if ($script:wslExit -eq 0) { exit 0 } else { Write-Host 'คืนค่า local ไม่สำเร็จ' -ForegroundColor Red; exit 1 } }
  Write-Host $(if ($have) { 'ยืนยันไม่ได้ว่าไม่มี tunnel เหลือ/ปิดประตูได้ -> ประตูยังปิดไว้ ไม่คืนค่า local' } else { 'มีตัวเปิดอีกชุดกำลังรัน: ปิดประตูและ tunnel ให้แล้ว ไม่คืนค่า local (ตัวเปิดนั้นจะหยุดเอง)' }) -ForegroundColor Red; exit 1
}
# ห้ามรันซ้อน: mutex ระดับเครื่อง (หลุดเองเมื่อโปรเซสจบ)
$script:launchTicks = [DateTime]::UtcNow.Ticks   # เวลาเริ่มของตัวเปิดนี้ (ก่อนขอ mutex) — ธง -Stop ที่ใหม่กว่านี้ = สั่งให้ตัวเปิดนี้หยุด; ไม่ลบธงเลย (ไม่มีช่องให้ลบธงใหม่ทิ้ง)
$script:mtx = New-Object System.Threading.Mutex($false, 'Global\webapp-start-public')
if (-not $script:mtx.WaitOne(0)) { Write-Host 'มี start-public.ps1 อีกชุดกำลังรันอยู่ — หยุด (ไม่แตะอะไร)'; exit 1 }
# ธงเก่าจากรอบก่อน (เวลาเก่ากว่าเวลาเริ่มของเรา) ไม่นับ; ธงที่อ่านค่าไม่ได้ใช้เวลาแก้ไฟล์แทน; ถ้าไม่แน่ใจ = ถือว่าถูกสั่งหยุด
function StopRequested {
  if (-not (Test-Path $StopFlag)) { return $false }
  try { $raw = [string](Get-Content $StopFlag -Raw -ErrorAction Stop); if ($raw -match '^\s*(\d{10,})(\s|$)') { $t = [long]$Matches[1] } else { $t = (Get-Item $StopFlag -ErrorAction Stop).LastWriteTimeUtc.Ticks } }
  catch { return $true }
  return ($t -ge $script:launchTicks)
}
function CheckCancel { if (StopRequested) { Fail 'ถูกสั่ง -Stop ระหว่างเปิด — ยกเลิก' } }
# (1) ปิดประตูก่อนทำอย่างอื่น
Write-Host '== (1) ปิดประตู'; Hook 'close' | ForEach-Object { Write-Host $_ }
if ($script:wslExit -ne 0) { Fail 'ปิดประตูไม่สำเร็จ' }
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
CheckCancel   # ตรวจอีกครั้งทันทีก่อนเริ่ม tunnel
$script:proc = Start-Process -FilePath $Cloudflared -ArgumentList 'tunnel', '--url', 'http://127.0.0.1:8080', '--no-autoupdate', '--logfile', $TunLog -WindowStyle Hidden -PassThru
$proc = $script:proc; Set-Content -Path $PidFile -Value $proc.Id
$ownStart = $proc.StartTime.ToUniversalTime().ToString('yyyyMMddHHmmss')
$hostName = $null
for ($i = 0; $i -lt 30 -and -not $hostName; $i++) { Start-Sleep 2; if (Test-Path $TunLog) { $m = Select-String -Path $TunLog -Pattern '[a-z0-9-]+\.trycloudflare\.com' | Select-Object -First 1; if ($m) { $hostName = $m.Matches[0].Value } } }
if (-not $hostName) { Fail 'ไม่ได้ชื่อ tunnel (ถ้าเห็น 429 รอ 1-2 นาที)' }
CheckCancel
# (5) hostname  (6) ด่านฉบับเต็ม
Write-Host '== (5) ตั้ง hostname + (6) ด่านฉบับเต็ม 9 ข้อ'
Hook "set-host $hostName" | ForEach-Object { Write-Host $_ }
if ($script:wslExit -ne 0) { Fail 'ตั้ง hostname ไม่สำเร็จ' }
# ประตูยังปิดต่อคนทั่วไป (503) แต่ผ่านหัว X-Gate-Probe (โทเค็นสุ่มของรอบนี้) เพื่อให้ด่านตรวจผ่าน HTTPS จริงของ tunnel ได้
Hook 'probe-open' | ForEach-Object { Write-Host $_ }
if ($script:wslExit -ne 0) { Fail 'เปิดประตูตรวจ (probe-open) ไม่ผ่าน' }
if (-not (Gate '1,2,3,4,5,6,7,8,9' $hostName $proc.Id $ownStart)) { Fail 'ด่านฉบับเต็มไม่ผ่าน' }
CheckCancel
# ตรวจซ้ำทันทีก่อนเปิดประตู (ไม่มีการรอคั่นกลาง): tunnel ยังเป็นตัวเดียวของเรา และประตูยังปิดต่อคนทั่วไป
Write-Host '== (6b) ตรวจซ้ำก่อนเปิดประตู (ข้อ 7 + ประตูยังปิด)'
if (-not (Gate '7' $hostName $proc.Id $ownStart)) { Fail 'ตรวจซ้ำก่อนเปิดประตูไม่ผ่าน' }
# (7) เปิดประตู (8) ตรวจซ้ำผ่าน tunnel
CheckCancel   # ตรวจอีกครั้งทันทีก่อนเปิดประตู
Write-Host '== (7) เปิดประตู'; Hook 'open' | ForEach-Object { Write-Host $_ }
if ($script:wslExit -ne 0) { Fail 'เปิดประตูไม่สำเร็จ' }
Write-Host '== (8) ตรวจซ้ำผ่าน tunnel จริง'
$u = "https://$hostName"
# รหัส HTTP ของคำขอเดียว; ลองใหม่เฉพาะเมื่อยังไม่มีคำตอบ HTTP (DNS/ต่อไม่ติดใน Windows ที่เพิ่งได้ชื่อใหม่) — ได้ status แล้วใช้ค่านั้นเลย
function Get-Code([string]$url, [hashtable]$hdr = @{}) {
  for ($i = 0; $i -lt 20; $i++) {
    try { return [int](Invoke-WebRequest $url -UseBasicParsing -Headers $hdr -MaximumRedirection 0).StatusCode }
    catch { $r = $_.Exception.Response; if ($r) { return [int]$r.StatusCode }; Start-Sleep 3 }
  }
  return 0
}
$up = Get-Code "$u/up"; $env404 = Get-Code "$u/.env"; $api401 = Get-Code "$u/api/v1/tasks" @{Accept='application/json'}
Write-Host "/up=$up (ต้อง 200) /.env=$env404 (ต้อง 404) /api/v1/tasks ไม่ล็อกอิน=$api401 (ต้อง 401)"
if ($up -ne 200 -or $env404 -ne 404 -or $api401 -ne 401) { Fail 'ผลตรวจผ่าน tunnel ไม่ตรง' }
$flow = W "cd '$ProjectDir' && python3 tools/crud_flow.py '$u' public"
$flow | ForEach-Object { Write-Host $_ }
if ($script:wslExit -ne 0) { Fail 'ล็อกอิน/CRUD ผ่าน tunnel ไม่ผ่าน' }
# (9)
Write-Host "== (9) พร้อมใช้ URL = $u  PID=$($proc.Id)   ปิดทันทีเมื่อจบ: powershell -File start-public.ps1 -ProjectDir '$ProjectDir' -Cloudflared '$Cloudflared' -Stop"
