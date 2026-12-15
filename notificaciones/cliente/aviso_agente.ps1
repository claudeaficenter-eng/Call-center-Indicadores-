# Aviso de login para agentes del call center (piloto).
# Corre en el PC del agente con Windows PowerShell 5.1. Pregunta cada pocos segundos
# a alerta.php si a este PC le toca loguearse y, si es asi, muestra una notificacion de Windows.
#
# Pruebas:  powershell -ExecutionPolicy Bypass -File aviso_agente.ps1 -Agente 1139 -Simular 7 -UnaVez

param(
    [string]$Url = 'http://192.168.1.141/notificaciones/alerta.php',
    [string]$Agente = '',          # para pruebas: consultar por numero de agente en vez de por PC
    [int]$Simular = 0,             # para pruebas: fingir N llamadas en espera
    [int]$CadaSegundos = 10,
    [int]$RepetirMinutos = 2,
    [switch]$UnaVez
)

$AppId = '{1AC14E77-02E7-4E5D-B744-2EB1AE5198B7}\WindowsPowerShell\v1.0\powershell.exe'
[void][Windows.UI.Notifications.ToastNotificationManager, Windows.UI.Notifications, ContentType = WindowsRuntime]
[void][Windows.Data.Xml.Dom.XmlDocument, Windows.Data.Xml.Dom.XmlDocument, ContentType = WindowsRuntime]

function Show-Aviso($titulo, $texto, $detalle, $link) {
    $e = [System.Security.SecurityElement]
    $xml = @"
<toast scenario="reminder" activationType="protocol" launch="$($e::Escape($link))">
  <visual><binding template="ToastGeneric">
    <text>$($e::Escape($titulo))</text>
    <text>$($e::Escape($texto))</text>
    <text placement="attribution">$($e::Escape($detalle))</text>
  </binding></visual>
  <actions>
    <action content="Abrir Issabel" activationType="protocol" arguments="$($e::Escape($link))"/>
    <action content="Cerrar" activationType="system" arguments="dismiss"/>
  </actions>
  <audio src="ms-winsoundevent:Notification.Looping.Alarm" loop="false"/>
</toast>
"@
    $doc = New-Object Windows.Data.Xml.Dom.XmlDocument
    $doc.LoadXml($xml)
    $toast = New-Object Windows.UI.Notifications.ToastNotification $doc
    $toast.Tag = 'aviso-login'
    [Windows.UI.Notifications.ToastNotificationManager]::CreateToastNotifier($AppId).Show($toast)
}

$consulta = if ($Agente) { "agente=$Agente" } else { "pc=$env:COMPUTERNAME" }
if ($Simular -gt 0) { $consulta += "&simular=$Simular" }
$ultimoAviso = [datetime]::MinValue

while ($true) {
    try {
        $r = Invoke-RestMethod -Uri "$Url`?$consulta" -TimeoutSec 8
        $yo = @($r.agentes | Where-Object { $_.notificar }) | Select-Object -First 1
        if ($yo) {
            if (((Get-Date) - $ultimoAviso).TotalMinutes -ge $RepetirMinutos) {
                Show-Aviso $yo.titulo $yo.mensaje $yo.detalle $r.url
                $ultimoAviso = Get-Date
            }
        } else {
            $ultimoAviso = [datetime]::MinValue   # la condicion paso: el proximo aviso sale de una
        }
        if ($UnaVez) { $r | ConvertTo-Json -Depth 4; break }
    } catch {
        if ($UnaVez) { Write-Warning "No se pudo consultar $Url : $_"; break }
        # servidor caido o sin red: se reintenta en silencio
    }
    Start-Sleep -Seconds $CadaSegundos
}
