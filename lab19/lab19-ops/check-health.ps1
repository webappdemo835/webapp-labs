# check-health.ps1 — ทางเลือกบน Windows PowerShell (เส้นทางบังคับของ Lab คือ ops/check-health.sh ใน WSL)
# ใช้: .\check-health.ps1 -Live http://127.0.0.1:8190/up -Ready "http://127.0.0.1:8190/up?ready=1" [-Interval 5] [-Timeout 3] [-FailAfter 3] [-Count 0] [-Log logs\health.log]
# สำเร็จ = HTTP 2xx เท่านั้น (3xx/4xx/5xx/timeout/ต่อไม่ได้ = ล้ม; ไม่ตาม redirect); ล้มติดกัน >= FailAfter = พิมพ์ ALERT และจบด้วย exit 2
param([Parameter(Mandatory = $true)][string]$Live, [string]$Ready = '', [int]$Interval = 5, [int]$Timeout = 3, [int]$FailAfter = 3, [int]$Count = 0, [string]$Log = 'logs\health.log')
if ($Timeout -ge $Interval) { Write-Error "Timeout ($Timeout) ต้องสั้นกว่า Interval ($Interval)"; exit 64 }
New-Item -ItemType Directory -Force -Path (Split-Path -Parent $Log) | Out-Null
$streak = @{ live = 0; ready = 0 }; $alert = $false; $n = 0
function Probe([string]$name, [string]$url) {
    $code = 0; $sw = [Diagnostics.Stopwatch]::StartNew()
    try {
        $req = [Net.HttpWebRequest]::Create($url); $req.Timeout = $Timeout * 1000; $req.AllowAutoRedirect = $false
        $res = $req.GetResponse(); $code = [int]$res.StatusCode; $res.Close()
    } catch [Net.WebException] {
        if ($_.Exception.Response) { $code = [int]$_.Exception.Response.StatusCode } else { $code = 0 }
    }
    $sw.Stop(); $ok = ($code -ge 200 -and $code -le 299)
    if ($ok) { $script:streak[$name] = 0; $res = 'OK' } else { $script:streak[$name]++; $res = 'FAIL' }
    $c = if ($code -eq 0) { '000' } else { "$code" }
    Add-Content -Path $Log -Value ("{0} {1} {2} {3}ms {4} streak={5}" -f (Get-Date -Format 'yyyy-MM-ddTHH:mm:sszzz'), $name, $c, $sw.ElapsedMilliseconds, $res, $script:streak[$name])
    if ($script:streak[$name] -ge $FailAfter) { $msg = "ALERT: $name ล้มติดกัน $($script:streak[$name]) ครั้ง (code=$c)"; Add-Content -Path $Log -Value $msg; [Console]::Error.WriteLine($msg); $script:alert = $true }
}
while ($true) {
    Probe 'live' $Live; if ($Ready) { Probe 'ready' $Ready }
    $n++
    if ($Count -gt 0 -and $n -ge $Count) { break }
    if ($alert) { break }
    Start-Sleep -Seconds $Interval
}
$lines = Get-Content $Log | Where-Object { $_ -match ' (OK|FAIL) ' }
$ok = ($lines | Where-Object { $_ -match ' OK ' }).Count; $tot = $lines.Count
Write-Output ("สรุป: probe สำเร็จ {0} / {1} = {2:N1}% (ประมาณจากการสุ่มตรวจ)" -f $ok, $tot, $(if ($tot) { $ok * 100.0 / $tot } else { 0 }))
if ($alert) { exit 2 } else { exit 0 }
