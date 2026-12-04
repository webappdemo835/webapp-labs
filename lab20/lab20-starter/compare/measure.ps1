# measure.ps1 - วัดเวลาเริ่ม + working set ของ Laravel / Express / FastAPI บนเครื่องเดียวกัน (โปรโตคอล D7: 5 รอบ, median คำนวณด้วยสคริปต์)
# ใช้ (ไม่ต้องแอดมิน): powershell -NoProfile -File measure.ps1 -LaravelDir <แอป Laravel ที่ migrate+seed แล้ว> -ExpressDir <โฟลเดอร์ Express> -FastApiDir <โฟลเดอร์ main.py> -VenvPython <python.exe ใน venv> -OutDir <โฟลเดอร์เขียนไฟล์ log>
# หน่วย: Windows WorkingSet64 รวมทั้งต้นไม้โปรเซส (ไม่ใช่ RSS/private memory) ของเครื่องที่วัดเท่านั้น; ไม่ใช่ผลเปรียบเทียบคุณภาพ
param([Parameter(Mandatory=$true)][string]$LaravelDir,[Parameter(Mandatory=$true)][string]$ExpressDir,[Parameter(Mandatory=$true)][string]$FastApiDir,[Parameter(Mandatory=$true)][string]$VenvPython,[Parameter(Mandatory=$true)][string]$OutDir)
$ErrorActionPreference = 'Continue'
$php = "$env:USERPROFILE\.config\herd\bin\php84\php.exe"; $venvpy = $VenvPython; $app = $LaravelDir; $R = $OutDir
$env:Path = "C:\Program Files\nodejs;" + $env:Path
Write-Output ("# OS: " + [System.Environment]::OSVersion.VersionString + " | SAC state=" + (Get-ItemProperty 'HKLM:\SYSTEM\CurrentControlSet\Control\CI\Policy').VerifiedAndReputablePolicyState + " | plain user | RAM " + [math]::Round((Get-CimInstance Win32_ComputerSystem).TotalPhysicalMemory/1GB,1) + " GB")
$svc = @{
  laravel = @{ exe=$php; args=@('artisan','serve','--host=127.0.0.1','--port=8000','--no-reload'); cwd=$app; port=8000; url='http://127.0.0.1:8000/up' }
  express = @{ exe='C:\Program Files\nodejs\node.exe'; args=@('src\server.js'); cwd=$ExpressDir; port=3000; url='http://127.0.0.1:3000/api/v1/tasks' }
  fastapi = @{ exe=$venvpy; args=@('-m','uvicorn','main:app','--host','127.0.0.1','--port','8031'); cwd=$FastApiDir; port=8031; url='http://127.0.0.1:8031/api/v1/tasks' }
}
$roots = @{}
function Tree($rootPid) { $all = @($rootPid); $queue = @($rootPid); while ($queue.Count) { $p = $queue[0]; $queue = $queue[1..($queue.Count)]; $kids = Get-CimInstance Win32_Process -Filter "ParentProcessId=$p" -ErrorAction SilentlyContinue; foreach ($k in $kids) { $all += $k.ProcessId; $queue += $k.ProcessId } }; $all | Select-Object -Unique }
function WS($pids) { $s = 0; foreach ($i in $pids) { $pr = Get-Process -Id $i -ErrorAction SilentlyContinue; if ($pr) { $s += $pr.WorkingSet64 } }; [math]::Round($s / 1MB, 1) }
# finer-grained probe than Invoke-WebRequest: System.Net.Http raw socket connect + GET, no 1-s start-up step
Add-Type -AssemblyName System.Net.Http
$hc = New-Object System.Net.Http.HttpClient; $hc.Timeout = [TimeSpan]::FromSeconds(3)
function Http($u) { try { $r = $hc.GetAsync($u).GetAwaiter().GetResult(); [int]$r.StatusCode } catch { 0 } }
function Start-Svc($n) {
  $s = $svc[$n]; $sw = [Diagnostics.Stopwatch]::StartNew()
  $p = Start-Process $s.exe -ArgumentList $s.args -WorkingDirectory $s.cwd -WindowStyle Hidden -PassThru -RedirectStandardOutput "$R\$n.out" -RedirectStandardError "$R\$n.err"
  $roots[$n] = $p.Id; $code = 0
  while ($sw.Elapsed.TotalSeconds -lt 40) { $code = Http $s.url; if ($code -gt 0) { break }; Start-Sleep -Milliseconds 50 }
  [pscustomobject]@{ ready_s = [math]::Round($sw.Elapsed.TotalSeconds, 2); http = $code }
}
function Stop-Svc($n) {
  $tree = Tree $roots[$n]; taskkill /PID $roots[$n] /T /F | Out-Null; Start-Sleep -Milliseconds 800
  $left = @($tree | Where-Object { Get-Process -Id $_ -ErrorAction SilentlyContinue })
  $listen = @(Get-NetTCPConnection -LocalPort $svc[$n].port -State Listen -ErrorAction SilentlyContinue)
  [pscustomobject]@{ tree_pids = $tree.Count; processes_left = $left.Count; port_still_listening = $listen.Count }
}
function Med($v) { $s = @($v | Sort-Object); $s[[math]::Floor(($s.Count-1)/2)] }
Write-Output "## B) startup + working set (sum over process tree) for the 3 Lab frameworks Laravel / Express / FastAPI; 5 runs each (same protocol as r2 but probe = HttpClient every 50 ms, so ready_s is no longer quantised at 1.05 s); idle = 1 s after first HTTP response; after = after 200 sequential GETs; median = middle of 5 sorted values (computed by script from the raw values below)"
foreach ($n in 'laravel','express','fastapi') {
  $rows = @()
  for ($i = 1; $i -le 5; $i++) {
    $a = Start-Svc $n; Start-Sleep 1; $idle = WS (Tree $roots[$n])
    1..200 | ForEach-Object { Http $svc[$n].url | Out-Null }
    $aft = WS (Tree $roots[$n]); Stop-Svc $n | Out-Null
    $rows += [pscustomobject]@{ s = $a.ready_s; idle = $idle; after = $aft }
  }
  Write-Output ("{0}: ready_s runs={1} median={2} min={3} max={4} | working set MB idle runs={5} median={6} | after 200 GET runs={7} median={8}" -f $n, (($rows.s) -join '/'), (Med $rows.s), (($rows.s|Measure-Object -Minimum).Minimum), (($rows.s|Measure-Object -Maximum).Maximum), (($rows.idle) -join '/'), (Med $rows.idle), (($rows.after) -join '/'), (Med $rows.after))
}
Write-Output "# units: summed Windows WorkingSet64 over the whole process tree (not RSS, not private memory); demo PC only"
