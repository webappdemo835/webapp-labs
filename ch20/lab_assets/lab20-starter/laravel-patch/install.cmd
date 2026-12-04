@echo off
rem install.cmd - install / verify / rollback the chapter 20 Reverb patch with the php on PATH (Herd). No PowerShell, no execution policy change.
rem usage: install.cmd install|verify|rollback LARAVEL_ROOT   (LARAVEL_ROOT = taskboard14 with the chapter 16 Sanctum SPA patch)
if "%~2"=="" goto usage
where php >nul 2>nul
if errorlevel 1 goto nophp
php "%~dp0patch.php" %1 %2
exit /b %errorlevel%
:usage
echo usage: install.cmd install^|verify^|rollback LARAVEL_ROOT
exit /b 1
:nophp
echo php not found in PATH: open a new window after installing Herd, or call php.exe by full path
exit /b 1
