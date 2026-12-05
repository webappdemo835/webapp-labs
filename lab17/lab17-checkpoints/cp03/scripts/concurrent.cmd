@echo off
rem concurrent.cmd - equivalent of concurrent.ps1 for PCs that block PowerShell scripts (ASCII only on purpose: cmd.exe reads batch files in the OEM code page).
rem BASE_URL defaults to http://127.0.0.1:3000 . Needs curl.exe (included in Windows 11).
if "%BASE_URL%"=="" set BASE_URL=http://127.0.0.1:3000
start "" /b curl.exe -s -o NUL -w "block elapsed=%%{time_total}s\n" %BASE_URL%/block
ping -n 2 127.0.0.1 >NUL
curl.exe -s -o NUL -w "ping elapsed=%%{time_total}s (sent while /block is running)\n" %BASE_URL%/ping
ping -n 4 127.0.0.1 >NUL
