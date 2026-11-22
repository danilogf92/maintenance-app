@echo off
setlocal
set "audit_project=%~1"
if not defined audit_project set "audit_project=%~dp0."
powershell.exe -NoLogo -NoProfile -ExecutionPolicy Bypass -File "%~dp0data\tools\revisar-datos-v1\RevisarDatos.ps1" -ProjectPath "%audit_project%" %2
exit /b %errorlevel%
