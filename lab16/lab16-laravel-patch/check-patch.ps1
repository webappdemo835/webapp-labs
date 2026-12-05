# check-patch.ps1 — ตรวจแพตช์ Sanctum SPA ด้วยคำขอ HTTP จริง (Windows PowerShell; ใช้ curl.exe)
# ใช้: $env:DEMO_PW = Read-Host 'รหัสสาธิต'; .\check-patch.ps1 [-Api http://127.0.0.1:8000] [-Origin http://127.0.0.1:5173]
# ต้องเริ่ม php artisan serve ก่อน; exit 0 เมื่อผ่านทุกข้อ
param([string]$Api = 'http://127.0.0.1:8000', [string]$Origin = 'http://127.0.0.1:5173')
if (-not $env:DEMO_PW) { throw 'ตั้ง $env:DEMO_PW ก่อน' }
$jar = Join-Path $env:TEMP ('chk-' + [guid]::NewGuid().ToString('N') + '.txt'); $fail = 0
function Code { curl.exe -s -o NUL -w '%{http_code}' @args }
function Xsrf { $l = (Get-Content $jar | Where-Object { $_ -match 'XSRF-TOKEN' }) | Select-Object -Last 1; [uri]::UnescapeDataString(($l -split "`t")[6]) }
function Ck($name, $got, $want) { if ("$got" -eq "$want") { "PASS  $name = $got" } else { $script:fail = 1; "FAIL  $name = $got (ต้องได้ $want)" } }
function Body($email, $pw) { $f = Join-Path $env:TEMP 'chk-body.json'; [IO.File]::WriteAllText($f, (@{email = $email; password = $pw } | ConvertTo-Json -Compress), (New-Object Text.UTF8Encoding $false)); "@$f" }
$J = @('-H', 'Accept: application/json'); $JC = @('-H', 'Accept: application/json', '-H', 'Content-Type: application/json')
"readiness /up: $(Code "$Api/up")"
$pre = curl.exe -s -D - -o NUL -X OPTIONS -H "Origin: $Origin" -H 'Access-Control-Request-Method: GET' "$Api/sanctum/csrf-cookie"
Ck 'preflight csrf-cookie' (($pre | Select-Object -First 1) -split ' ')[1] 204
Ck 'preflight Allow-Credentials' ((($pre | Select-String -Pattern '^access-control-allow-credentials' ) -split ': ')[1].Trim().ToLower()) 'true'
Ck 'GET /api/v1/tasks ยังไม่ล็อกอิน' (Code @J "$Api/api/v1/tasks") 401
Ck 'login ไม่มี Origin (negative control)' (Code -X POST @JC -d (Body 'somying@example.com' 'x') "$Api/api/v1/auth/login") 403
Ck 'login จาก Origin ที่ไม่อนุญาต (negative control)' (Code -X POST -H 'Origin: http://127.0.0.1:5999' @JC -d (Body 'somying@example.com' 'x') "$Api/api/v1/auth/login") 403
Ck 'csrf-cookie' (Code -b $jar -c $jar -H "Origin: $Origin" @J "$Api/sanctum/csrf-cookie") 204
Ck 'login ไม่ใส่ X-XSRF-TOKEN (negative control)' (Code -b $jar -c $jar -X POST -H "Origin: $Origin" @JC -d (Body 'somying@example.com' $env:DEMO_PW) "$Api/api/v1/auth/login") 419
Ck 'login รหัสผ่านผิด' (Code -b $jar -c $jar -X POST -H "Origin: $Origin" @JC -H "X-XSRF-TOKEN: $(Xsrf)" -d (Body 'somying@example.com' 'wrong-password') "$Api/api/v1/auth/login") 401
Ck 'login ถูก' (Code -b $jar -c $jar -X POST -H "Origin: $Origin" @JC -H "X-XSRF-TOKEN: $(Xsrf)" -d (Body 'somying@example.com' $env:DEMO_PW) "$Api/api/v1/auth/login") 200
Ck 'GET /auth/me (คุกกี้เซสชัน)' (Code -b $jar -c $jar -H "Origin: $Origin" @J "$Api/api/v1/auth/me") 200
Ck 'GET /tasks หลังล็อกอิน (คุกกี้เซสชัน)' (Code -b $jar -c $jar -H "Origin: $Origin" @J "$Api/api/v1/tasks") 200
$st = Join-Path $env:TEMP 'chk-status.json'; [IO.File]::WriteAllText($st, '{"status":"doing"}', (New-Object Text.UTF8Encoding $false))
Ck 'PATCH ไม่ใส่ X-XSRF-TOKEN (negative control)' (Code -b $jar -c $jar -X PATCH -H "Origin: $Origin" @JC -d "@$st" "$Api/api/v1/tasks/2") 419
Ck 'PATCH งานของคนอื่น (Policy)' (Code -b $jar -c $jar -X PATCH -H "Origin: $Origin" @JC -H "X-XSRF-TOKEN: $(Xsrf)" -d "@$st" "$Api/api/v1/tasks/2") 403
Ck 'logout' (Code -b $jar -c $jar -X POST -H "Origin: $Origin" @J -H "X-XSRF-TOKEN: $(Xsrf)" "$Api/api/v1/auth/logout") 204
Ck 'GET /auth/me หลัง logout' (Code -b $jar -c $jar -H "Origin: $Origin" @J "$Api/api/v1/auth/me") 401
Ck 'logout ตอนยังไม่ล็อกอิน' (Code -b $jar -c $jar -X POST -H "Origin: $Origin" @J -H "X-XSRF-TOKEN: $(Xsrf)" "$Api/api/v1/auth/logout") 204
Remove-Item $jar, (Join-Path $env:TEMP 'chk-body.json'), $st -ErrorAction SilentlyContinue
if ($fail -eq 0) { 'CHECK-PATCH OK' } else { 'CHECK-PATCH FAILED' }; exit $fail
