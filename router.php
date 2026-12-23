<?php
// Solo para la vista previa local con php -S (que no lee .htaccess): imita el .htaccess de la raíz.
// Uso: php -S 127.0.0.1:8099 router.php   (desde la carpeta del proyecto)
$p = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (preg_match('#^/(src|storage)(/|$)|/\.#', $p)) { http_response_code(403); exit('403'); }
if (preg_match('#^/(api|public|AgendamientoGCI)/#', $p)) return false;
$f = $_SERVER['DOCUMENT_ROOT'] . '/public' . ($p === '/' ? '/index.php' : $p);
if (!is_file($f)) { http_response_code(404); exit('404'); }
if (str_ends_with($f, '.php')) { chdir(dirname($f)); require $f; exit; }
$tipos = ['css'=>'text/css','js'=>'text/javascript','svg'=>'image/svg+xml','png'=>'image/png','ico'=>'image/x-icon','mp3'=>'audio/mpeg','wav'=>'audio/wav','jpeg'=>'image/jpeg'];
header('Content-Type: ' . ($tipos[pathinfo($f, PATHINFO_EXTENSION)] ?? 'application/octet-stream'));
readfile($f);
