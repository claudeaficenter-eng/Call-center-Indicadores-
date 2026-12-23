@echo off
rem Instala el aviso del call center en el PC del gestor. No necesita permisos de administrador:
rem se corre con la sesion de Windows del gestor (doble clic, desde la USB o una carpeta).
rem Para probar contra otro servidor:  instalar.bat http://IP:PUERTO/.../api/notifications/alert.php
setlocal
set "URL=%~1"
if "%URL%"=="" set "URL=http://192.168.1.141/call-center-indicadores/api/notifications/alert.php"
set "DEST=%LOCALAPPDATA%\AvisoCallCenter"
set "INICIO=%APPDATA%\Microsoft\Windows\Start Menu\Programs\Startup\AvisoCallCenter.vbs"

echo.
echo  Instalando aviso del call center ...
echo.

rem 1. Cerrar la version anterior si esta corriendo.
powershell -NoProfile -Command "Get-CimInstance Win32_Process -Filter \"Name='powershell.exe'\" | Where-Object { $_.ProcessId -ne $PID -and $_.CommandLine -like '*aviso_agente.ps1*' } | ForEach-Object { Stop-Process -Id $_.ProcessId -Force }"

rem 2. Copiar el programa a la carpeta del usuario.
if not exist "%DEST%" mkdir "%DEST%"
copy /Y "%~dp0aviso_agente.ps1" "%DEST%\aviso_agente.ps1" >nul
if errorlevel 1 (
    echo  ERROR: no se pudo copiar aviso_agente.ps1. Copia la carpeta "cliente" completa y vuelve a intentar.
    pause
    exit /b 1
)
if exist "%~dp0Afi.ico" copy /Y "%~dp0Afi.ico" "%DEST%\Afi.ico" >nul
if exist "%~dp0Afi.png" copy /Y "%~dp0Afi.png" "%DEST%\Afi.png" >nul

rem 3. Lanzador oculto (sin ventana) y arranque con Windows.
> "%DEST%\iniciar.vbs" echo CreateObject("WScript.Shell").Run "powershell.exe -NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -File ""%DEST%\aviso_agente.ps1"" -Url ""%URL%""", 0, False
copy /Y "%DEST%\iniciar.vbs" "%INICIO%" >nul

rem 4. Vigilante: cada 5 minutos lo abre si se cerro (si ya esta abierto, la copia nueva se cierra sola).
schtasks /Create /F /SC MINUTE /MO 5 /TN "AvisoCallCenter" /TR "wscript.exe \"%DEST%\iniciar.vbs\"" >nul 2>&1
if errorlevel 1 (
    echo  ATENCION: no se pudo crear la tarea que lo reabre. Igual arranca al iniciar Windows.
) else (
    echo  OK: queda vigilado, se reabre solo si se cierra.
)

rem 5. Comprobar que el servidor responde y que este PC esta en la lista.
powershell -NoProfile -ExecutionPolicy Bypass -Command "$pc = [System.Net.Dns]::GetHostName(); Write-Host ('  Nombre de este PC: ' + $pc); try { $r = Invoke-RestMethod -Uri ('%URL%?pc=' + $pc) -TimeoutSec 8; if ($r.error) { Write-Host ('  ATENCION: ' + $pc + ' no esta en la lista. Pide que lo agreguen en src/Modules/Notifications/config.php') -ForegroundColor Yellow } else { Write-Host ('  OK: el servidor responde. Este PC avisara a ' + $r.agentes[0].nombre + '.') -ForegroundColor Green } } catch { Write-Host '  ATENCION: no se pudo conectar con el servidor.' -ForegroundColor Yellow; Write-Host '  El aviso queda instalado y se conectara solo cuando el servidor este disponible.' }"

rem 6. Arrancarlo ya.
wscript "%DEST%\iniciar.vbs"

echo.
echo  Listo. Busca el icono de Aficenter junto al reloj (puede estar en la flecha ^ de iconos ocultos).
echo  Clic derecho en el icono: muestra el estado y permite ver un aviso de prueba.
echo  Para quitarlo: desinstalar.bat
echo.
pause
