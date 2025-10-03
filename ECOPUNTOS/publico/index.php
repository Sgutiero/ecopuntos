<?php
// publico/index.php
require_once __DIR__ . '/includes/config.php'; // inicia sesión + $mysqli

if (!ob_get_level()) ob_start();

/* Normaliza ruta */
$ruta = isset($_GET['ruta']) ? basename(str_replace('\\', '/', trim($_GET['ruta']))) : 'inicio';
if ($ruta === '') $ruta = 'inicio';

/* Logout */
if ($ruta === 'salir') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    header('Location: index.php?ruta=inicio');
    exit;
}

/* Lista blanca */
$VISTAS = [
    // público/usuario
    'inicio',
    'login',
    'registro',
    'perfil',
    'programar',
    'rutas',
    'canjear',
    'pqrs',
    // admin
    'dashboard',
    'admin_reportes',
    'admin_pqrs',
    'admin_usuarios',
    'admin_recolecciones',
    'admin_empresas',
    // reportes imprimibles
    'reporte_usuarios',
    'reporte_recolecciones',     // ← Auditoría de recolecciones (nuevo diseño)
    'reporte_pqrs_pendientes',
    'reporte_pqrs_resueltas',
    'reporte_pqrs_auditoria',    // ← NUEVO (auditoría PQRS)
    'reporte_empresa',           // ← NUEVO (reportes por empresa)
    // 404
    '404'
];

if (!in_array($ruta, $VISTAS, true)) $ruta = '404';
$vista = __DIR__ . '/vistas/' . $ruta . '.php';

require_once __DIR__ . '/includes/header.php';
is_file($vista) ? require $vista : require __DIR__ . '/vistas/404.php';
require_once __DIR__ . '/includes/footer.php';

if (ob_get_level()) ob_end_flush();
