@echo off
rem Quita el aviso del call center de este PC.
setlocal
set "DEST=%LOCALAPPDATA%\AvisoCallCenter"
set "INICIO=%APPDATA%\Microsoft\Windows\Start Menu\Programs\Startup\AvisoCallCenter.vbs"

rem Quitar el vigilante primero, para que no lo vuelva a abrir.
schtasks /Delete /F /TN "AvisoCallCenter" >nul 2>&1

rem Cerrar el aviso si esta corriendo (solo el proceso de aviso_agente.ps1).
powershell -NoProfile -Command "Get-CimInstance Win32_Process -Filter \"Name='powershell.exe'\" | Where-Object { $_.ProcessId -ne $PID -and $_.CommandLine -like '*aviso_agente.ps1*' } | ForEach-Object { Stop-Process -Id $_.ProcessId -Force }"

if exist "%INICIO%" del "%INICIO%"
if exist "%DEST%" rmdir /S /Q "%DEST%"

echo.
echo  Aviso del call center desinstalado de este PC.
echo.
pause
