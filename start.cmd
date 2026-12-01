@echo off
chcp 65001 >nul
title ZayenMassage - web messenger
cd /d "%~dp0"

set "PHP_EXE="
if exist "%~dp0php\php.exe" set "PHP_EXE=%~dp0php\php.exe"
if not defined PHP_EXE for %%P in (php.exe) do if not "%%~$PATH:P"=="" set "PHP_EXE=%%~$PATH:P"

if not defined PHP_EXE (
  echo [ZayenMassage] PHP not found.
  echo Install PHP 8.2+ or put the php folder next to this file.
  pause
  exit /b 1
)

set "PHP_INI=%~dp0php\php.ini"
set "PHP_ARGS=-S 127.0.0.1:5192 -t public public/router.php"
if exist "%PHP_INI%" set "PHP_ARGS=-c "%PHP_INI%" -S 127.0.0.1:5192 -t public public/router.php"

echo.
echo   ZayenMassage - PHP server
echo   http://127.0.0.1:5192
echo   Owner panel: http://127.0.0.1:5192/admin
echo   Login: owner / owner
echo   Close this window to stop the server.
echo.

start "" http://127.0.0.1:5192/
"%PHP_EXE%" %PHP_ARGS%
pause
