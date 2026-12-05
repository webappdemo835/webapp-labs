# concurrent.ps1 — ขั้น 3: ยิง /block (ลูป 2 วินาที) ค้างไว้ แล้วยิง /ping ระหว่างนั้น วัดเวลาที่ /ping รอ
# ใช้: powershell -NoProfile -File scripts\concurrent.ps1 [-BaseUrl http://127.0.0.1:3000]
# ไม่ต้องแก้ execution policy ของเครื่อง ; ถ้า Windows บล็อกไฟล์ที่ดาวน์โหลด ให้ใช้ concurrent.cmd (เนื้อหาเทียบเท่า)
param([string]$BaseUrl = 'http://127.0.0.1:3000')
$blocker = Start-Job -ScriptBlock { param($u) curl.exe -s -o NUL -w "block elapsed=%{time_total}s`n" "$u/block" } -ArgumentList $BaseUrl
Start-Sleep -Milliseconds 300
$t = Measure-Command { curl.exe -s "$BaseUrl/ping" | Out-Null }
"ping elapsed = {0:N2} s (ยิงระหว่างที่ /block ทำงาน)" -f $t.TotalSeconds
Receive-Job $blocker -Wait -AutoRemoveJob
