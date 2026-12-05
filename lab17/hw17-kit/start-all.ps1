<#
 start-all.ps1 - starts the three services on fixed ports and checks that each one is listening.
   Laravel API   http://127.0.0.1:8000   (php artisan serve)
   ai-service    http://127.0.0.1:8100   (python -m uvicorn, never the fastapi.exe launcher)
   React (Vite)  http://127.0.0.1:5173   (npm.cmd run dev)
 Usage (in the project folder that holds project-api, ai-service and project-web):
   .\start-all.ps1                 start everything that exists
   .\start-all.ps1 -Only ai        start only ai-service   (ai | api | web, comma separated)
   .\start-all.ps1 -Stop           stop ONLY the processes this script started (pids in .run\pids.txt)
 Rules: it never kills a process it did not start. If a port is busy it prints who owns it and stops; choose another port with -AiPort etc.
 The key is read from the AI_SERVICE_KEY environment variable or from ai-service\.env (never printed). No execution-policy change is needed
 if the file was created locally; a downloaded copy may be blocked: use start-all.cmd instead (same behaviour) or run Unblock-File once on a file you trust.
#>
param([string[]]$Only = @('ai','api','web'), [switch]$Stop, [int]$ApiPort = 8000, [int]$AiPort = 8100, [int]$WebPort = 5173,
      [string]$ApiDir = "$PSScriptRoot\project-api", [string]$AiDir = "$PSScriptRoot\ai-service", [string]$WebDir = "$PSScriptRoot\project-web")
$run = "$PSScriptRoot\.run"; $pidFile = "$run\pids.txt"
if ($Stop) {
  if (-not (Test-Path $pidFile)) { "no pid file: nothing started by this script"; exit 0 }
  Get-Content $pidFile | ForEach-Object { $n, $p = $_ -split '='; if (Get-Process -Id $p -ErrorAction SilentlyContinue) { & taskkill.exe /T /F /PID $p | Out-Null; "stopped $n (pid $p)" } else { "$n (pid $p) already gone" } }
  Remove-Item $pidFile; exit 0
}
$want = @{ ai = @($AiPort, $AiDir, 'ai-service'); api = @($ApiPort, $ApiDir, 'Laravel API'); web = @($WebPort, $WebDir, 'React') }
$todo = $Only | Where-Object { $want.ContainsKey($_) -and (Test-Path $want[$_][1]) }
foreach ($k in $Only) { if (-not (Test-Path $want[$k][1])) { "skip ${k}: folder not found: $($want[$k][1])" } }
# preflight: every port free?
$busy = $false
foreach ($k in $todo) {
  $c = Get-NetTCPConnection -LocalPort $want[$k][0] -State Listen -ErrorAction SilentlyContinue
  if ($c) { $busy = $true; $pr = Get-Process -Id $c[0].OwningProcess -ErrorAction SilentlyContinue; "port $($want[$k][0]) ($($want[$k][2])) is already in use by pid $($c[0].OwningProcess) ($($pr.ProcessName)). Not touching it: stop it yourself or pick another port." }
}
if ($busy) { exit 1 }
New-Item -ItemType Directory -Force $run | Out-Null; if (Test-Path $pidFile) { Remove-Item $pidFile }
if ($todo -contains 'ai') {
  $py = "$AiDir\.venv\Scripts\python.exe"; if (-not (Test-Path $py)) { "ai-service: create the venv first (README step: python -m venv .venv ...)"; exit 1 }
  $p = Start-Process -FilePath $py -ArgumentList @('-m','uvicorn','app:app','--host','127.0.0.1','--port',"$AiPort",'--no-access-log') -WorkingDirectory $AiDir -PassThru -WindowStyle Hidden -RedirectStandardOutput "$run\ai.out" -RedirectStandardError "$run\ai.err"
  "ai=$($p.Id)" | Add-Content $pidFile
}
if ($todo -contains 'api') {
  $p = Start-Process -FilePath 'php' -ArgumentList @('artisan','serve','--host=127.0.0.1',"--port=$ApiPort") -WorkingDirectory $ApiDir -PassThru -WindowStyle Hidden -RedirectStandardOutput "$run\api.out" -RedirectStandardError "$run\api.err"
  "api=$($p.Id)" | Add-Content $pidFile
}
if ($todo -contains 'web') {
  $p = Start-Process -FilePath 'npm.cmd' -ArgumentList @('run','dev','--','--host','127.0.0.1','--port',"$WebPort",'--strictPort') -WorkingDirectory $WebDir -PassThru -WindowStyle Hidden -RedirectStandardOutput "$run\web.out" -RedirectStandardError "$run\web.err"
  "web=$($p.Id)" | Add-Content $pidFile
}
$fail = $false
foreach ($k in $todo) {
  $ok = $false; for ($i = 0; $i -lt 60 -and -not $ok; $i++) { Start-Sleep -Milliseconds 500; $ok = [bool](Get-NetTCPConnection -LocalPort $want[$k][0] -State Listen -ErrorAction SilentlyContinue) }
  if ($ok) { "OK   $($want[$k][2]) listening on 127.0.0.1:$($want[$k][0])" } else { $fail = $true; "FAIL $($want[$k][2]) did not start: see $run\$k.err" }
}
"stop with: .\start-all.ps1 -Stop"
if ($fail) { exit 1 }
