@echo off
setlocal
cd /d "%~dp0"
echo === Five Star POS setup ===
where php >nul 2>nul
if errorlevel 1 goto nophp

if exist vendor\autoload.php goto skipcomposer
where composer >nul 2>nul
if errorlevel 1 goto nocomposer
call composer install --no-interaction
if errorlevel 1 goto fail
:skipcomposer

if not exist .env copy .env.example .env >nul
php artisan key:generate --force
if not exist database\database.sqlite type nul > database\database.sqlite
php artisan migrate --force
if errorlevel 1 goto fail
php artisan storage:link

echo.
echo Setup complete. Double-click run.bat, then open http://127.0.0.1:8000
echo and register the first account - it becomes the administrator.
pause
exit /b 0

:nophp
echo PHP is not installed or not in PATH.
pause
exit /b 1

:nocomposer
echo Composer is not installed or not in PATH.
pause
exit /b 1

:fail
echo Setup failed. Read the error above.
pause
exit /b 1
