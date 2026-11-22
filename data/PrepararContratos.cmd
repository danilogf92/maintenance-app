@echo off
setlocal
powershell.exe -NoLogo -NoProfile -ExecutionPolicy Bypass -File "%~dp0PrepararContratos.ps1" -Config "%~dp0configuracion.ini"
set "importExit=%errorlevel%"
echo.
pause
exit /b %importExit%
