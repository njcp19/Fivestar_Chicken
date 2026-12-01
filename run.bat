@echo off
cd /d "%~dp0"
php artisan migrate --force
start "" http://127.0.0.1:8000
php artisan serve
