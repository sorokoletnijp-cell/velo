@echo off
setlocal
cd /d "%~dp0public"

set "PHP=php"
if exist "%USERPROFILE%\bin\php\php.exe" set "PHP=%USERPROFILE%\bin\php\php.exe"
if exist "%~dp0..\tools\php84\php.exe" set "PHP=%~dp0..\tools\php84\php.exe"
if exist "%~dp0tools\php84\php.exe" set "PHP=%~dp0tools\php84\php.exe"

echo VeloRent Laravel: http://127.0.0.1:8000/
echo Press Ctrl+C to stop the server.

rem Scheduler sends hourly rental deadline emails.
start "VeloRent scheduler" /B "%PHP%" "%~dp0artisan" schedule:work

"%PHP%" -S 127.0.0.1:8000 router.php
endlocal
