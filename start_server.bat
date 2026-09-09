@echo off
cd /d %~dp0
echo Starting PHP Development Server...
php -S localhost:8000
pause
