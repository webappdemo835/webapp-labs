@echo off
rem start-all.cmd - same as start-all.ps1 for machines where PowerShell scripts are blocked. Usage: start-all.cmd [ai] [api] [web]   (no argument = all that exist)
rem Ports: ai 8100, api 8000, web 5173 (override with the environment variables AI_PORT, API_PORT, WEB_PORT). It never kills anything: a busy port stops the script. Close the opened windows to stop the services.
setlocal EnableDelayedExpansion
if not defined AI_PORT set "AI_PORT=8100"
if not defined API_PORT set "API_PORT=8000"
if not defined WEB_PORT set "WEB_PORT=5173"
set "ROOT=%~dp0"
set "TODO=%*"
if "%TODO%"=="" set "TODO=ai api web"
for %%S in (%TODO%) do (
  if /I "%%S"=="ai"  set "P=%AI_PORT%" & set "D=%ROOT%ai-service"
  if /I "%%S"=="api" set "P=%API_PORT%" & set "D=%ROOT%project-api"
  if /I "%%S"=="web" set "P=%WEB_PORT%" & set "D=%ROOT%project-web"
  if exist "!D!" (
    netstat -ano | findstr /R /C:":!P! .*LISTENING" >nul
    if not errorlevel 1 ( echo port !P! is already in use - not touching it. Stop that program yourself or change the port. & exit /b 1 )
  ) else ( echo skip %%S: folder not found !D! )
)
for %%S in (%TODO%) do (
  if /I "%%S"=="ai" if exist "%ROOT%ai-service" start "ai-service" /D "%ROOT%ai-service" cmd /c ".venv\Scripts\python.exe -m uvicorn app:app --host 127.0.0.1 --port %AI_PORT% --no-access-log"
  if /I "%%S"=="api" if exist "%ROOT%project-api" start "laravel-api" /D "%ROOT%project-api" cmd /c "php artisan serve --host=127.0.0.1 --port=%API_PORT%"
  if /I "%%S"=="web" if exist "%ROOT%project-web" start "react-web" /D "%ROOT%project-web" cmd /c "npm.cmd run dev -- --host 127.0.0.1 --port %WEB_PORT% --strictPort"
)
rem wait up to ~30 s for each listener
for %%S in (%TODO%) do (
  if /I "%%S"=="ai"  set "P=%AI_PORT%" & set "D=%ROOT%ai-service"
  if /I "%%S"=="api" set "P=%API_PORT%" & set "D=%ROOT%project-api"
  if /I "%%S"=="web" set "P=%WEB_PORT%" & set "D=%ROOT%project-web"
  if exist "!D!" (
    set "OK="
    for /L %%I in (1,1,30) do if not defined OK ( netstat -ano | findstr /R /C:":!P! .*LISTENING" >nul && set "OK=1" || ping -n 2 127.0.0.1 >nul )
    if defined OK ( echo OK   %%S listening on 127.0.0.1:!P! ) else ( echo FAIL %%S did not start )
  )
)
endlocal
