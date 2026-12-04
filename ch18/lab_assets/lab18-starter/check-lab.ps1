<#
 check-lab.ps1 — preflight ฝั่ง Windows ก่อนคาบ Lab 18 (ขั้น A0/B0): อ่านอย่างเดียว ไม่แก้ค่า Windows/WSL/ไฟร์วอลล์/PostgreSQL ใดเลย
 ใช้ (PowerShell ผู้ใช้ปกติ ไม่ต้องแอดมิน ไม่เปลี่ยน ExecutionPolicy):
   powershell -NoProfile -File check-lab.ps1 [-Distro Ubuntu] [-WslUser <ชื่อ>] [-Cloudflared C:\path\cloudflared.exe]
 ตรวจ: wsl -l -v ของบัญชีนี้, %UserProfile%\.wslconfig (networkingMode), เจ้าของพอร์ต + excludedportrange, PostgreSQL 127.0.0.1:5432,
       config เดิมของ cloudflared, ขาออก 7844, curl.exe/nslookup.exe แล้วเรียก check-lab.sh ใน WSL
#>
param([string]$Distro = '', [string]$WslUser = '', [string]$Cloudflared = '', [ValidateSet('a', 'b', 'all')][string]$Part = 'all')
$ErrorActionPreference = 'Continue'
$script:fail = 0; $script:warn = 0
function Ok($m) { Write-Host "PASS  $m" }
function No($m) { Write-Host "FAIL  $m" -ForegroundColor Red; $script:fail++ }
function Wn($m) { Write-Host "WARN  $m" -ForegroundColor Yellow; $script:warn++ }
Write-Host "# check-lab.ps1 ($Part) — $(Get-Date -Format yyyy-MM-dd)  ผู้ใช้ Windows: $env:USERNAME (ไม่แสดงชื่อเต็ม/อีเมล)"
# 1) WSL ของบัญชีนี้
$wslArgs = @(); if ($Distro) { $wslArgs += @('-d', $Distro) }; if ($WslUser) { $wslArgs += @('-u', $WslUser) }
$old = [Console]::OutputEncoding; [Console]::OutputEncoding = [Text.Encoding]::Unicode
$lv = (& wsl.exe -l -v 2>&1 | Out-String) -replace "`0", ''; [Console]::OutputEncoding = $old
if ($lv -match 'Running|Stopped') { Ok 'wsl -l -v เห็น distro ของบัญชีนี้'; $lv.Trim().Split("`n") | ForEach-Object { Write-Host "      $($_.TrimEnd())" } }
else { No 'wsl -l -v ไม่เห็น distro — ให้ IT ติดตั้ง/นำเข้า distro ต่อบัญชี (ไม่มีข้อความทางการยืนยันว่า distro ต่อบัญชีอัตโนมัติ)' }
# 2) .wslconfig ฝั่ง Windows (ไม่ใช่ ~/.wslconfig ใน Linux)
$wc = Join-Path $env:USERPROFILE '.wslconfig'
if (Test-Path $wc) { $m = Select-String -Path $wc -Pattern '^\s*networkingMode\s*=\s*(\w+)' | Select-Object -First 1
  if ($m -and $m.Matches[0].Groups[1].Value -ieq 'mirrored') { Ok '.wslconfig: networkingMode=mirrored (WSL ต่อ 127.0.0.1:5432 ของ Windows ได้)' } else { Wn '.wslconfig ไม่มี networkingMode=mirrored — ส่วน A ต้องใช้ PostgreSQL ในโฮสต์ Linux ที่ IT ติดตั้ง' } }
else { Wn "ไม่พบ $wc — ใช้ NAT ปกติ: ต่อ PostgreSQL ของ Windows ที่ 127.0.0.1:5432 จาก WSL ไม่ได้" }
# 3) พอร์ต
$ports = 80, 443, 3000, 5173, 5432, 8000, 8080, 8081, 8086, 8100, 8443, 8444, 9084
$listen = Get-NetTCPConnection -State Listen -ErrorAction SilentlyContinue | Where-Object { $_.LocalPort -in $ports }
foreach ($p in $ports) { $h = $listen | Where-Object LocalPort -eq $p | Select-Object -First 1
  if ($h) { $pn = (Get-Process -Id $h.OwningProcess -ErrorAction SilentlyContinue).ProcessName; $msg = "พอร์ต $p ถูกฟังที่ $($h.LocalAddress) โดย $pn"
    if ($p -in 80, 443, 5432, 9084) { Wn "$msg (ปกติของเครื่องสาธิต: Herd/PostgreSQL — Lab ไม่ใช้พอร์ตนี้)" } else { No "$msg — ปิดก่อนเริ่ม Lab หรือเปลี่ยนพอร์ตด้วยตัวแปร NGINX_HTTP_PORT/NGINX_TLS_PORT" } }
  else { Ok "พอร์ต $p ว่างฝั่ง Windows" } }
$ex = (& netsh interface ipv4 show excludedportrange protocol=tcp 2>&1 | Out-String)
$hits = @(); foreach ($line in $ex.Split("`n")) { if ($line -match '^\s*(\d+)\s+(\d+)') { $a = [int]$Matches[1]; $b = [int]$Matches[2]; foreach ($p in 3000, 5173, 8000, 8080, 8081, 8086, 8100, 8443, 8444) { if ($p -ge $a -and $p -le $b) { $hits += "$p in $a-$b" } } } }
if ($hits) { No "พอร์ตของ Lab อยู่ในช่วงที่ Windows สงวน (excludedportrange): $($hits -join ', ') — bind จะล้ม ให้เปลี่ยนพอร์ตของ Lab" } else { Ok 'ไม่มีพอร์ตของ Lab ในช่วงที่ Windows สงวน (netsh excludedportrange)' }
# 4) PostgreSQL ที่ 127.0.0.1:5432
$pgr = Get-Command pg_isready.exe -ErrorAction SilentlyContinue
if ($pgr) { $o = (& $pgr.Source -h 127.0.0.1 -p 5432 2>&1 | Out-String).Trim(); if ($o -match 'accepting') { Ok "pg_isready: $o" } else { No "pg_isready: $o" } }
else { $c = New-Object Net.Sockets.TcpClient; $t = $c.ConnectAsync('127.0.0.1', 5432); if ($t.Wait(2000) -and $c.Connected) { Ok '127.0.0.1:5432 ต่อ TCP ได้ (ไม่พบ pg_isready.exe ใน PATH จึงตรวจแค่การต่อ)' } else { No '127.0.0.1:5432 ต่อไม่ได้' }; $c.Close() }
# 5) เครื่องมือในตัว Windows + cloudflared
foreach ($n in 'curl.exe', 'nslookup.exe', 'ssh.exe', 'tar.exe') { if (Get-Command $n -ErrorAction SilentlyContinue) { Ok "$n พร้อม" } else { No "ไม่พบ $n" } }
foreach ($f in @("$env:USERPROFILE\.cloudflared\config.yml", "$env:USERPROFILE\.cloudflared\config.yaml", 'C:\etc\cloudflared\config.yml')) { if (Test-Path $f) { Wn "พบ $f — config เดิมของ cloudflared ทำให้ Quick Tunnel ทำงานผิด (สคริปต์ไม่ลบไฟล์ของผู้ใช้; ย้ายออกเองชั่วคราวหรือใช้ HTTPS ในเครื่องแทน)" } }
if ($Cloudflared) { if (Test-Path $Cloudflared) { $sig = Get-AuthenticodeSignature $Cloudflared; Ok "cloudflared: $($sig.Status) / $(($sig.SignerCertificate.Subject -split ',')[0])" } else { No "ไม่พบ $Cloudflared" } }
$t7 = Test-NetConnection -ComputerName region1.v2.argotunnel.com -Port 7844 -WarningAction SilentlyContinue
if ($t7.TcpTestSucceeded) { Ok 'ขาออก 7844/TCP ถึง Cloudflare ได้' } else { Wn 'ขาออก 7844/TCP ไม่ได้ — ใช้หลักฐานเทียบเท่า (HTTPS ในเครื่อง) แทน tunnel; ไม่หลบนโยบายไฟร์วอลล์' }
# 6) ฝั่ง WSL
$here = Split-Path -Parent $MyInvocation.MyCommand.Path
$wp = (& wsl.exe @wslArgs -e wslpath -u $here 2>&1 | Select-Object -First 1)
Write-Host '== check-lab.sh ใน WSL'
& wsl.exe @wslArgs -e bash -lc "cd '$wp' && ./check-lab.sh $Part" 2>&1 | ForEach-Object { Write-Host $_ }
if ($LASTEXITCODE -ne 0) { $script:fail++ }
Write-Host "CHECK-LAB.PS1: FAIL=$($script:fail) WARN=$($script:warn)"; if ($script:fail -gt 0) { exit 1 }
