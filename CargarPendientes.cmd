@echo off
setlocal
cd /d "%~dp0."
docker compose exec -T app php artisan data:import-pending %*
exit /b %errorlevel%
