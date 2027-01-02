# Call Center Aficenter: tablero en vivo

Tablero que se ve en el televisor de la oficina: llamadas en espera, en curso, abandonadas, objetivo de atención (meta del 90 %), tiempos de espera, llamadas por hora y estado de cada agente. También tiene la pestaña **Indicadores**, con consultas por período.

> **Esta carpeta es una copia de trabajo.** El tablero de los televisores se sirve desde otra carpeta, en http://192.168.1.141/Call_Center/. La versión desplegada de este proyecto está en `\\IPSAFICENTER\www\call-center-indicadores` (http://192.168.1.141/call-center-indicadores/, la que usan los gestores) y una copia en `\\192.168.1.19\www\call-center-indicadores`. Cambiar archivos aquí no afecta los televisores hasta que se copien allá.
>
> **La base de datos sí es la real.** Todo el código solo lee (`SELECT`); no agregues consultas que escriban.

## De dónde salen los datos

Los agentes contestan con Zoiper y se conectan y ponen en pausa desde la consola de agente de Issabel. El módulo Call Center de Issabel registra todo en MySQL:

- Servidor: `192.168.1.150`, puerto `3306`, base `call_center`.
- Tablas principales: `call_entry` (cada llamada), `current_call_entry` (llamadas en curso), `audit` (sesiones y pausas de los agentes), `agent`, `break`, `campaign_entry`.
- Entidades por campaña: ARL = 6 y 7, Emcali = 8, Comfenalco = las demás.

## Requisitos

- **PHP 8.1 o más nuevo** con las extensiones `mysqli` y `pdo_sqlite` activas; la segunda la usa el panel de administrador. En este equipo PHP viene con Laragon: `C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php.exe`. Para activar una extensión, quita el `;` de su línea `extension=...` en el `php.ini` y reinicia el servidor.
- **Acceso de red** al servidor de Issabel (`192.168.1.150:3306`) y a la carpeta compartida `\\192.168.1.141\Produccion`.
- **En el servidor (Apache de Laragon):** `mod_rewrite` activo y `AllowOverride All`, para que funcione el `.htaccess` de la raíz. El archivo `.env` no viaja con Git: al desplegar hay que copiarlo a mano (o crearlo desde `.env.example`).
- Un navegador (Chrome o Edge). La página carga jQuery, Font Awesome y Google Fonts desde internet.

Para comprobar PHP:

```powershell
php -v
php -m | findstr "mysqli pdo_sqlite"
```

Si `php` no se reconoce, agrega la carpeta de PHP de Laragon al `PATH` o usa la ruta completa del `php.exe`.

## Prender el tablero (vista previa local)

1. Abre una terminal (PowerShell o Warp) y ejecuta:

   ```powershell
   cd "\\192.168.1.141\Produccion\211. NICOLAS MURCIA\Call_Center"
   php -S 127.0.0.1:8099 router.php
   ```

   `router.php` hace en local lo mismo que el `.htaccess` en Apache: sirve `public/` y `api/` y bloquea `src/`, `storage/` y `.env`.

2. Abre en el navegador **http://127.0.0.1:8099/**.
3. Deja esa terminal abierta: si la cierras, el servidor se apaga. Para apagarlo a propósito usa `Ctrl + C`.

Para que otro equipo de la red lo vea, usa `0.0.0.0:8099` en lugar de `127.0.0.1:8099` y abre `http://<IP-de-este-equipo>:8099/index.php`.

**Carga para la base de datos:** cada pestaña abierta consulta la base de datos de Issabel cada segundo, unas 5 consultas por segundo. Cierra las pestañas de prueba que no estés usando.

### En el televisor

- Al abrir la página aparece el aviso "Toca la pantalla para activar el sonido". Hay que tocarla o hacer clic una vez; si no, el navegador bloquea la alarma sonora de ARL.
- Después de un cambio de estilos, recarga con `Ctrl + F5` para que no quede la versión anterior en caché.

## Archivos

```
Call_Center/
├── .htaccess        El navegador solo ve public/ y api/ (y AgendamientoGCI/, otra app)
├── .env             Datos de acceso a la BD de Issabel (no va a Git; plantilla: .env.example)
├── router.php       Vista previa local con php -S
├── public/          Páginas: index.php, admin.php, kpi-panel.php, prueba_sonido.php
│   └── assets/      css/, js/, img/ (logos, avatares), sounds/
├── api/             Lo que piden las páginas cada segundo
│   ├── calls/       list.php, current.php, waiting.php
│   ├── kpi/         dashboard.php, report.php
│   ├── directories/ emcali_numbers.php
│   └── notifications/alert.php  (lo consulta el programa de los PC)
├── src/             Código interno, bloqueado al navegador
│   ├── Config/database.php      Única conexión a Issabel: db()
│   └── Modules/
│       ├── Calls/avatares.php
│       ├── Kpi/historico.php
│       └── Notifications/       config.php (gestores y PC), avisos_db.php, cliente/ (USB)
└── storage/         Base de avisos y logs (no va a Git, bloqueado al navegador)
```

| Archivo | Qué hace |
|---|---|
| `public/index.php` | Página principal. Cada segundo pide los datos a `api/` y tiene la alarma. Con `?vista=indicadores` muestra la pestaña Indicadores. |
| `public/admin.php` | Panel de administrador: enviar avisos a los PC de los gestores y ver los últimos enviados. |
| `api/kpi/dashboard.php` | Tarjetas de KPI, objetivo de atención, tiempos de espera, llamadas por hora y resumen por cola (`report.php`). Con `?vista=indicadores` devuelve el JSON de la pestaña Indicadores (`src/Modules/Kpi/historico.php`). |
| `api/calls/current.php` | Tabla "Llamadas por agente" con su estado (en llamada, disponible, pausa, desconectado). |
| `api/calls/list.php` | Tabla "Llamadas en curso". |
| `api/calls/waiting.php` | Tabla "Llamadas en espera". |
| `public/assets/js/script.js` | Refresca la tabla de agentes y el reloj. |
| `public/assets/css/` | Estilos. El acomodo de la página está en `tailadmin-dashboard.css`. |

### Valores que se pueden ajustar

Al inicio de `api/kpi/dashboard.php`:

| Constante | Valor | Para qué |
|---|---|---|
| `OBJETIVO` | 90 | Meta de % de llamadas atendidas en el día. |
| `ALERTA_ESPERA` | 5 | Desde cuántas llamadas en espera la tarjeta se pone en rojo. |
| `ESPERA_OK` | 60 | Segundos de espera por debajo de los cuales el tiempo sale en verde. |
| `ESPERA_MAL` | 120 | Segundos de espera desde los cuales sale en rojo; entre los dos límites sale naranja. |

### Credenciales de la base de datos

El usuario y la clave de MySQL están solo en `.env`, en la raíz. Todos los archivos de `api/` se conectan con `db()` de `src/Config/database.php`. Si la clave cambia, se edita únicamente `.env`. En un servidor nuevo, copia `.env.example` como `.env` y completa la clave.

## Avisos a los agentes (`src/Modules/Notifications/`, piloto)

El PC de cada gestor recibe dos tipos de notificación de Windows:

1. **Automática:** cuando hay llamadas en espera y el gestor está desconectado de Issabel o lleva demasiado tiempo en pausa.
2. **Manual:** un mensaje que el administrador escribe en **Administrador** (`admin.php`), para un gestor o para todos.

Archivos:

- `config.php`: niveles de alerta (cuántas llamadas en espera) y agentes del piloto, con su número, nivel, tolerancia de pausa en minutos y nombre del PC. También la ruta de la base SQLite de avisos. No tiene la clave de la BD.
- `api/notifications/alert.php`: responde en JSON si hay que avisar y qué avisos manuales hay pendientes. Parámetros: `?pc=NOMBRE-PC` o `?agente=1136`, `&ultimo=ID` (último aviso manual ya mostrado) y `&simular=N` para fingir N llamadas en espera durante una prueba.
- `avisos_db.php` y `storage/avisos.sqlite`: base de los avisos manuales. Se crea sola la primera vez que se envía un aviso. La carpeta `storage/` necesita permiso de escritura para el servidor web y la bloquea un `.htaccess`, que solo funciona en Apache.
- `cliente/aviso_agente.ps1`: programa del PC del gestor. Queda residente con el ícono de Aficenter junto al reloj (clic derecho: estado y aviso de prueba), consulta `api/notifications/alert.php` cada 10 segundos y muestra cada aviso en una tarjeta centrada con el botón "Abrir Issabel": roja para el aviso automático y azul para los mensajes del coordinador. Si la tarjeta falla, sale la notificación normal de Windows. Deja un registro en `%LOCALAPPDATA%\AvisoCallCenter\aviso.log`. Para ver el diseño sin esperar un aviso: `aviso_agente.ps1 -Prueba urgente` (o `manual`).
- `cliente/Afi.ico`, `cliente/Afi.png`: ícono y logo del programa.
- `cliente/instalar.bat` y `cliente/desinstalar.bat`: instalan o quitan el programa en el PC del gestor.

**Sin login:** cualquiera que abra `admin.php` en la red puede enviar avisos. Es una decisión del piloto.

### Instalar el programa en el PC de un gestor

No necesita permisos de administrador. Debe hacerse con la sesión de Windows del gestor.

1. Copia **solo** la carpeta `src\Modules\Notifications\cliente` a la USB.
2. En el PC del gestor, doble clic en `instalar.bat` desde la USB. Este archivo:
   - cierra la versión anterior si estaba corriendo;
   - copia el programa a `%LOCALAPPDATA%\AvisoCallCenter`;
   - lo agrega al inicio de Windows del usuario, oculto y sin ventanas;
   - crea la tarea programada `AvisoCallCenter`, que cada 5 minutos lo vuelve a abrir si se cerró (si ya está abierto no hace nada). En portátiles con batería la tarea no corre;
   - muestra el nombre del PC y comprueba que el servidor responde y a qué gestor quedó asociado;
   - lo arranca de una vez.
3. Para actualizarlo, vuelve a correr `instalar.bat` con la carpeta `cliente` nueva.
4. Para quitarlo: doble clic en `desinstalar.bat`.

El PC se identifica por su nombre completo (comando `hostname`; no `%COMPUTERNAME%`, que se corta en 15 letras), que debe estar en `$AGENTES` de `src/Modules/Notifications/config.php`. Por defecto el programa consulta `http://192.168.1.141/call-center-indicadores/api/notifications/alert.php`. Para probar contra otro servidor: `instalar.bat http://IP:PUERTO/api/notifications/alert.php`.

Probar en local con el servidor de arriba encendido:

```powershell
# Ver la respuesta del servidor para un agente, simulando 6 llamadas en espera
Invoke-RestMethod "http://127.0.0.1:8099/api/notifications/alert.php?agente=1136&simular=6"

# Mostrar una notificación de prueba en este PC (Windows PowerShell 5.1)
powershell -ExecutionPolicy Bypass -File ".\src\Modules\Notifications\cliente\aviso_agente.ps1" -Url "http://127.0.0.1:8099/api/notifications/alert.php" -Agente 1136 -Simular 6 -UnaVez
```

Pendiente para salir del piloto:

- Servidor: desplegado en `\\IPSAFICENTER\www\call-center-indicadores` (= 192.168.1.141, Laragon) y copia en `\\192.168.1.19\www\call-center-indicadores`. Para actualizarlo, copiar allá los archivos cambiados.
- Ejecutar `instalar.bat` en cada PC.

## Problemas comunes

| Síntoma | Qué revisar |
|---|---|
| La página no abre | ¿Sigue abierta la terminal del servidor? Vuelve a correr el comando `php -S`. |
| "Error loading dashboard data." | No hay conexión a `192.168.1.150:3306` o cambió la clave de MySQL. |
| Las horas no cuadran | Las consultas usan la hora del servidor MySQL. Para PHP desde la consola, `src/Config/database.php` fija la zona `America/Bogota`. |
| No suena la alarma de ARL | Falta tocar la pantalla una vez después de abrir la página. |
| No se ven los cambios de estilo | Recarga con `Ctrl + F5`. |
