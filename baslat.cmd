@echo off
rem PARLA NK: siteyi bu bilgisayarda açar (derlenmiş CSS/JS ile, Vite gerekmez).
rem Kapatmak için bu pencerede Ctrl+C.
cd /d "%~dp0"
if exist public\hot del public\hot
start "" http://127.0.0.1:8151
php -d opcache.enable_cli=1 -d opcache.jit=disable -d max_execution_time=180 -S 127.0.0.1:8151 -t public vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
pause
