@echo off
setlocal EnableDelayedExpansion
cd /d "%~dp0"
rem Zoek de echte PHP-map (ook als php via winget een snelkoppeling is) en zet de extensies aan die de site nodig heeft.
for /f "delims=" %%i in ('php -r "echo dirname(realpath(PHP_BINARY));"') do set PHPDIR=%%i
if not exist "!PHPDIR!\ext\php_curl.dll" (
  for /d %%d in ("%LOCALAPPDATA%\Microsoft\WinGet\Packages\PHP.PHP*") do if exist "%%d\ext\php_curl.dll" set PHPDIR=%%d
)
set EXT=
for %%e in (curl openssl mbstring) do (
  php -r "exit(extension_loaded('%%e') ? 0 : 1);" >nul 2>&1
  if errorlevel 1 set EXT=!EXT! -d extension=%%e
)
if not "!EXT!"=="" set EXT=-d extension_dir="!PHPDIR!\ext" !EXT!
echo PHP-map: !PHPDIR!
if not "!EXT!"=="" echo Extra PHP-extensies aangezet:!EXT!
echo.
echo NANI site draait op http://localhost:8000  (sluit dit venster om te stoppen)
echo Mailcontrole: http://localhost:8000/__maildiag
start "" http://localhost:8000
php !EXT! -S localhost:8000 dev-router.php
pause
