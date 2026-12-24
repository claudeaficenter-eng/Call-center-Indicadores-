# Aviso Call Center: programa del PC del gestor (Windows PowerShell 5.1).
# Queda residente con un ícono junto al reloj, consulta api/notifications/alert.php cada pocos segundos
# y muestra los avisos en una tarjeta centrada. Lo arranca el inicio de Windows y,
# por si se cierra, una tarea programada lo vuelve a abrir cada 5 minutos (ver instalar.bat).
#
# Pruebas:
#   aviso_agente.ps1 -Prueba cola           muestra una tarjeta de ejemplo (cola | pico | manual)
#   aviso_agente.ps1 -Agente 1106 -Simular 7 -UnaVez   consulta una vez y muestra la respuesta

param(
    [string]$Url = 'http://192.168.1.141/call-center-indicadores/api/notifications/alert.php',
    [string]$Agente = '',          # para pruebas: consultar por número de agente en vez de por PC
    [int]$Simular = 0,             # para pruebas: fingir N llamadas en espera
    [int]$CadaSegundos = 10,
    [int]$RepetirMinutos = 2,
    [switch]$UnaVez,
    [ValidateSet('', 'cola', 'pico', 'manual', 'urgente')]
    [string]$Prueba = '',
    [string]$Captura = ''          # con -Prueba: guarda la tarjeta como PNG en vez de mostrarla
)

# Una sola copia por usuario: si ya está corriendo (inicio de Windows, tarea programada o
# instalador), la copia nueva se cierra sola antes de cargar nada.
$Residente = -not ($UnaVez -or $Prueba)
$unico = New-Object System.Threading.Mutex($false, 'Local\AvisoCallCenterAficenter')
if ($Residente -and -not $unico.WaitOne(0)) { exit }

Add-Type -AssemblyName PresentationFramework, PresentationCore, WindowsBase, System.Windows.Forms, System.Drawing

$Carpeta = $PSScriptRoot
$Equipo = [System.Net.Dns]::GetHostName()   # nombre completo (COMPUTERNAME se corta en 15 letras)
$Log = Join-Path $env:LOCALAPPDATA 'AvisoCallCenter\aviso.log'

function Write-Log($texto) {
    if (-not $Residente) { return }
    try {
        $dir = Split-Path $Log; if (-not (Test-Path $dir)) { [void](New-Item -ItemType Directory $dir) }
        if ((Test-Path $Log) -and (Get-Item $Log).Length -gt 512KB) { Move-Item $Log "$Log.anterior" -Force }
        Add-Content -Path $Log -Value ('{0:yyyy-MM-dd HH:mm:ss}  {1}' -f (Get-Date), $texto) -Encoding UTF8
    } catch { }
}

# ---------------------------------------------------------------------------------------------
# Tarjeta del aviso
# ---------------------------------------------------------------------------------------------

# cola: llamadas en espera y el gestor sin loguear. pico: se acerca una hora pico. manual: mensaje del coordinador.
# Tarjeta oscura con un brillo del color del tipo en la esquina (urgente = nombre anterior de cola).
$Estilos = @{
    cola    = @{ Acento = '#F0708F'; Icono = [char]0xE717 }   # rosado, teléfono
    pico    = @{ Acento = '#6C8CFF'; Icono = [char]0xE823 }   # azul, reloj
    manual  = @{ Acento = '#4ADE9A'; Icono = [char]0xE8BD }   # verde, mensaje
}
$Estilos.urgente = $Estilos.cola

# Quita emojis del inicio y del final: la tarjeta ya lleva su ícono.
function Limpiar($t) { if ($t) { ("$t" -replace '^[^\p{L}\p{N}]+', '' -replace '[\s\p{So}\p{Cs}]+$', '').Trim() } else { '' } }

function New-Tarjeta($titulo, $meta, $mensaje, $link, $tipo) {
    $s = $Estilos[$tipo]
    $a = $s.Acento.TrimStart('#')
    $e = [System.Security.SecurityElement]
    [xml]$xaml = @"
<Window xmlns="http://schemas.microsoft.com/winfx/2006/xaml/presentation"
        xmlns:x="http://schemas.microsoft.com/winfx/2006/xaml"
        Title="Aviso Call Center" Width="620" SizeToContent="Height"
        WindowStartupLocation="CenterScreen" WindowStyle="None" AllowsTransparency="True"
        Background="Transparent" Topmost="True" ShowInTaskbar="True" ResizeMode="NoResize"
        FontFamily="Segoe UI Variable Text, Segoe UI">
  <Window.Resources>
    <Style x:Key="Boton" TargetType="Button">
      <Setter Property="FontSize" Value="15"/>
      <Setter Property="Foreground" Value="White"/>
      <Setter Property="Cursor" Value="Hand"/>
      <Setter Property="Margin" Value="0,0,14,0"/>
      <Setter Property="Template">
        <Setter.Value>
          <ControlTemplate TargetType="Button">
            <Border x:Name="Fondo" Background="#2C2D33" CornerRadius="6" Padding="30,11">
              <ContentPresenter HorizontalAlignment="Center" VerticalAlignment="Center"/>
            </Border>
            <ControlTemplate.Triggers>
              <Trigger Property="IsMouseOver" Value="True"><Setter TargetName="Fondo" Property="Background" Value="#3A3B42"/></Trigger>
              <Trigger Property="IsPressed" Value="True"><Setter TargetName="Fondo" Property="Background" Value="#24252A"/></Trigger>
            </ControlTemplate.Triggers>
          </ControlTemplate>
        </Setter.Value>
      </Setter>
    </Style>
  </Window.Resources>
  <Window.Triggers>
    <EventTrigger RoutedEvent="Window.Loaded">
      <BeginStoryboard>
        <Storyboard>
          <DoubleAnimation Storyboard.TargetName="Raiz" Storyboard.TargetProperty="Opacity" From="0" To="1" Duration="0:0:0.25"/>
          <DoubleAnimation Storyboard.TargetName="Desliza" Storyboard.TargetProperty="Y" From="28" To="0" Duration="0:0:0.35">
            <DoubleAnimation.EasingFunction><CubicEase EasingMode="EaseOut"/></DoubleAnimation.EasingFunction>
          </DoubleAnimation>
        </Storyboard>
      </BeginStoryboard>
    </EventTrigger>
  </Window.Triggers>

  <Grid x:Name="Raiz" Opacity="0" Margin="30">
    <Grid.RenderTransform><TranslateTransform x:Name="Desliza"/></Grid.RenderTransform>
    <Border CornerRadius="16" Background="#1E1F24" BorderThickness="1.2">
      <Border.BorderBrush>
        <LinearGradientBrush StartPoint="1,0" EndPoint="0,1">
          <GradientStop Color="#CC$a" Offset="0"/><GradientStop Color="#22FFFFFF" Offset="0.45"/><GradientStop Color="#14FFFFFF" Offset="1"/>
        </LinearGradientBrush>
      </Border.BorderBrush>
      <Border.Effect><DropShadowEffect Color="Black" BlurRadius="34" ShadowDepth="10" Direction="270" Opacity="0.45"/></Border.Effect>
      <Grid>
        <!-- Brillo del color del aviso desde la esquina superior derecha -->
        <Border CornerRadius="16">
          <Border.Background>
            <RadialGradientBrush Center="1,0" GradientOrigin="1,0" RadiusX="0.75" RadiusY="1.25">
              <GradientStop Color="#99$a" Offset="0"/><GradientStop Color="#33$a" Offset="0.45"/><GradientStop Color="#00$a" Offset="1"/>
            </RadialGradientBrush>
          </Border.Background>
        </Border>

        <Button x:Name="Cerrar" HorizontalAlignment="Right" VerticalAlignment="Top" Margin="0,14,16,0" Cursor="Hand" ToolTip="Cerrar"
                Background="Transparent" BorderThickness="0" Foreground="#D0D3DA">
          <Button.Template><ControlTemplate TargetType="Button"><Border Background="Transparent" Padding="6"><ContentPresenter/></Border></ControlTemplate></Button.Template>
          <TextBlock Text="$([char]0xE711)" FontFamily="Segoe Fluent Icons, Segoe MDL2 Assets" FontSize="16"/>
        </Button>

        <Grid Margin="34,34,40,32">
          <Grid.ColumnDefinitions><ColumnDefinition Width="Auto"/><ColumnDefinition Width="*"/></Grid.ColumnDefinitions>
          <Border Width="46" Height="46" CornerRadius="23" BorderBrush="$($s.Acento)" BorderThickness="2.5" VerticalAlignment="Center" Margin="0,0,26,0">
            <TextBlock Text="$($s.Icono)" FontFamily="Segoe Fluent Icons, Segoe MDL2 Assets" FontSize="20"
                       Foreground="$($s.Acento)" HorizontalAlignment="Center" VerticalAlignment="Center"/>
          </Border>
          <StackPanel Grid.Column="1">
            <TextBlock Text="$($e::Escape($titulo))" FontSize="22" FontWeight="Bold" Foreground="White" TextWrapping="Wrap" Margin="0,0,24,0"/>
            <TextBlock Text="$($e::Escape($mensaje))" FontSize="17" Foreground="#D0D3DA" TextWrapping="Wrap" Margin="0,10,0,0" LineHeight="25"/>
            <TextBlock x:Name="Meta" Text="$($e::Escape($meta))" FontSize="13" Foreground="#8B90A0" TextWrapping="Wrap" Margin="0,6,0,0"/>
            <StackPanel Orientation="Horizontal" Margin="0,22,0,0">
              <Button x:Name="Abrir" Style="{StaticResource Boton}" Content="Abrir Issabel"/>
              <Button x:Name="Entendido" Style="{StaticResource Boton}" Content="Entendido"/>
            </StackPanel>
          </StackPanel>
        </Grid>
      </Grid>
    </Border>
  </Grid>
</Window>
"@
    $win = [Windows.Markup.XamlReader]::Load((New-Object System.Xml.XmlNodeReader $xaml))
    if (-not $meta) { $win.FindName('Meta').Visibility = 'Collapsed' }

    $win.FindName('Cerrar').Add_Click({ $win.Close() }.GetNewClosure())
    $win.FindName('Entendido').Add_Click({ $win.Close() }.GetNewClosure())
    $win.FindName('Abrir').Add_Click({ try { Start-Process $link } catch { }; $win.Close() }.GetNewClosure())
    $win.Add_MouseLeftButtonDown({ try { $win.DragMove() } catch { } }.GetNewClosure())
    $win.Add_KeyDown({ if ($_.Key -eq 'Escape') { $win.Close() } }.GetNewClosure())
    $win.Add_Loaded({ $win.Activate() }.GetNewClosure())
    return $win
}

function Show-Tarjeta($encabezado, $meta, $mensaje, $link, $tipo) {
    $win = New-Tarjeta $encabezado $meta $mensaje $link $tipo
    $sonido = if ($tipo -ne 'manual') { "$env:windir\Media\Alarm01.wav" } else { "$env:windir\Media\Windows Notify System Generic.wav" }
    if (Test-Path $sonido) { try { (New-Object Media.SoundPlayer $sonido).Play() } catch { } }
    $win.Show()
    return $win
}

# Respaldo si la tarjeta falla: notificación normal de Windows.
function Show-Toast($titulo, $texto, $link) {
    try {
        [void][Windows.UI.Notifications.ToastNotificationManager, Windows.UI.Notifications, ContentType = WindowsRuntime]
        [void][Windows.Data.Xml.Dom.XmlDocument, Windows.Data.Xml.Dom.XmlDocument, ContentType = WindowsRuntime]
        $e = [System.Security.SecurityElement]
        $doc = New-Object Windows.Data.Xml.Dom.XmlDocument
        $doc.LoadXml("<toast scenario=`"reminder`" activationType=`"protocol`" launch=`"$($e::Escape($link))`"><visual><binding template=`"ToastGeneric`"><text>$($e::Escape($titulo))</text><text>$($e::Escape($texto))</text></binding></visual><actions><action content=`"Abrir Issabel`" activationType=`"protocol`" arguments=`"$($e::Escape($link))`"/><action content=`"Cerrar`" activationType=`"system`" arguments=`"dismiss`"/></actions></toast>")
        $appId = '{1AC14E77-02E7-4E5D-B744-2EB1AE5198B7}\WindowsPowerShell\v1.0\powershell.exe'
        [Windows.UI.Notifications.ToastNotificationManager]::CreateToastNotifier($appId).Show((New-Object Windows.UI.Notifications.ToastNotification $doc))
    } catch { Write-Log "No se pudo mostrar el aviso: $_" }
}

function Show-Aviso($encabezado, $meta, $mensaje, $link, $tipo) {
    try { return Show-Tarjeta $encabezado $meta $mensaje $link $tipo }
    catch { Write-Log "Falló la tarjeta, uso notificación de Windows: $_"; Show-Toast $encabezado $mensaje $link; return $null }
}

# ---------------------------------------------------------------------------------------------
# Modo prueba: una tarjeta de ejemplo
# ---------------------------------------------------------------------------------------------
if ($Prueba) {
    $ej = @{
        cola    = @('7 llamadas en espera', 'La más antigua lleva 3 min esperando', 'Módulo 3, logueate en Issabel')
        urgente = @('7 llamadas en espera', 'La más antigua lleva 3 min esperando', 'Módulo 3, logueate en Issabel')
        pico    = @('Hora pico a las 8:00 am', 'Empieza en 2 min', 'Módulo 3, se acerca la hora pico: logueate en Issabel')
        manual  = @('Mensaje de coordinación', 'Enviado a las 10:30 · para todos', 'Hay muchas llamadas en cola, por favor conéctate')
    }[$Prueba]
    $win = New-Tarjeta $ej[0] $ej[1] $ej[2] 'https://192.168.1.150' $Prueba
    if ($Captura) {
        # Dibuja la tarjeta fuera de pantalla y la guarda como PNG (para revisar el diseño).
        $win.WindowStartupLocation = 'Manual'; $win.Left = -10000; $win.ShowActivated = $false
        $win.Add_ContentRendered({
            $t = New-Object Windows.Threading.DispatcherTimer
            $t.Interval = [TimeSpan]::FromSeconds(1.5)
            $t.Add_Tick({
                $this.Stop()
                $bmp = New-Object Windows.Media.Imaging.RenderTargetBitmap ([int]$win.ActualWidth), ([int]$win.ActualHeight), 96, 96, ([Windows.Media.PixelFormats]::Pbgra32)
                $bmp.Render($win.Content)
                $enc = New-Object Windows.Media.Imaging.PngBitmapEncoder
                $enc.Frames.Add([Windows.Media.Imaging.BitmapFrame]::Create($bmp))
                $fs = [IO.File]::Create($Captura); $enc.Save($fs); $fs.Close()
                $win.Close()
            })
            $t.Start()
        })
    }
    [void]$win.ShowDialog()
    exit
}

# ---------------------------------------------------------------------------------------------
# Consulta al servidor
# ---------------------------------------------------------------------------------------------
$consulta = if ($Agente) { "agente=$Agente" } else { "pc=$([uri]::EscapeDataString($Equipo))&usuario=$([uri]::EscapeDataString($env:USERNAME))" }
if ($Simular -gt 0) { $consulta += "&simular=$Simular" }

if ($UnaVez) {
    try { Invoke-RestMethod -Uri "$Url`?$consulta" -TimeoutSec 8 | ConvertTo-Json -Depth 4 }
    catch { Write-Warning "No se pudo consultar $Url : $_" }
    exit
}

$script:ultimoId = 0                       # último aviso manual ya mostrado
$script:ultimoAuto = [datetime]::MinValue  # cuándo salió el último aviso automático
$script:tarjetaAuto = $null                # tarjeta automática abierta (para no apilar varias)
$script:estado = ''

function Set-Estado($texto) {
    if ($texto -eq $script:estado) { return }
    $script:estado = $texto
    $itemEstado.Text = $texto
    $icono.Text = ('Aviso Call Center: ' + $texto).Substring(0, [Math]::Min(63, ('Aviso Call Center: ' + $texto).Length))
    Write-Log $texto
}

function Invoke-Consulta {
    try {
        $r = Invoke-RestMethod -Uri "$Url`?$consulta&ultimo=$script:ultimoId" -TimeoutSec 6
    } catch {
        Set-Estado 'sin conexión con el servidor'
        return
    }
    if ($r.error) { Set-Estado "este PC ($Equipo) no está en la lista"; return }
    Set-Estado ('activo, avisando a ' + (@($r.agentes | ForEach-Object nombre) -join ', '))

    foreach ($m in @($r.avisos)) {
        if (-not $m) { continue }
        $tipo = if ($m.tipo -in 'cola', 'pico', 'manual') { $m.tipo } else { 'manual' }   # color elegido en el panel
        [void](Show-Aviso 'Mensaje de coordinación' $m.detalle $m.mensaje $r.url $tipo)
        $script:ultimoId = [Math]::Max($script:ultimoId, [int]$m.id)
        Write-Log "Mensaje manual $($m.id) mostrado"
    }

    $yo = @($r.agentes | Where-Object { $_.notificar }) | Select-Object -First 1
    $abierta = $script:tarjetaAuto -and $script:tarjetaAuto.IsVisible
    if ($yo) {
        if (-not $abierta -and ((Get-Date) - $script:ultimoAuto).TotalMinutes -ge $RepetirMinutos) {
            $tipo = if ($yo.tipo -in 'cola', 'pico') { $yo.tipo } else { 'cola' }   # servidor viejo sin "tipo": cola
            $script:tarjetaAuto = Show-Aviso (Limpiar $yo.titulo) $yo.detalle (Limpiar $yo.mensaje) $r.url $tipo
            $script:ultimoAuto = Get-Date
            Write-Log "Aviso automático: $($yo.titulo)"
        }
    } else {
        # La condición pasó (se logueó o bajó la cola): se cierra el aviso y el próximo sale de una.
        if ($abierta) { $script:tarjetaAuto.Close() }
        $script:ultimoAuto = [datetime]::MinValue
    }
}

# ---------------------------------------------------------------------------------------------
# Programa residente: ícono junto al reloj + consulta periódica
# ---------------------------------------------------------------------------------------------
$app = New-Object System.Windows.Application
$app.ShutdownMode = 'OnExplicitShutdown'
$app.Add_DispatcherUnhandledException({ Write-Log "Error: $($_.Exception.Message)"; $_.Handled = $true })

$icono = New-Object System.Windows.Forms.NotifyIcon
$ico = Join-Path $Carpeta 'Afi.ico'
$icono.Icon = if (Test-Path $ico) { New-Object System.Drawing.Icon $ico } else { [System.Drawing.SystemIcons]::Information }
$icono.Text = 'Aviso Call Center'
$menu = New-Object System.Windows.Forms.ContextMenuStrip
$itemEstado = $menu.Items.Add('Conectando...')
$itemEstado.Enabled = $false
[void]$menu.Items.Add('-')
$menu.Items.Add('Ver un aviso de prueba').Add_Click({
    [void](Show-Aviso 'Aviso de prueba' 'Así se ven los avisos del call center' 'Si ves esto, el programa está funcionando.' 'https://192.168.1.150' 'manual')
})
$icono.ContextMenuStrip = $menu
$icono.Visible = $true

$timer = New-Object Windows.Threading.DispatcherTimer
$timer.Interval = [TimeSpan]::FromSeconds($CadaSegundos)
$timer.Add_Tick({ try { Invoke-Consulta } catch { Write-Log "Error en la consulta: $_" } })

Write-Log "Programa iniciado en $Equipo (usuario $env:USERNAME), servidor $Url"
try {
    $timer.Start()
    Invoke-Consulta
    [void]$app.Run()
} finally {
    $icono.Visible = $false
    $icono.Dispose()
    Write-Log 'Programa cerrado'
}
