@echo off
title Laravel SQL Server - Monitor Kas Kecil Bengkel
color 0B
echo ========================================================
echo   MEMULAI LARAVEL SQL SERVER - MONITOR KAS KECIL BENGKEL
echo   URL Kasir : http://127.0.0.1:8000/
echo   URL Bank  : http://127.0.0.1:8000/bank
echo ========================================================
echo.
php artisan serve --host=127.0.0.1 --port=8000
pause
