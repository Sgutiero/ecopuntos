<?php
// publico/vistas/dashboard.php
if (!isset($_SESSION['usuario'])) {
    header('Location: index.php?ruta=login');
    exit;
}

$usuario = $_SESSION['usuario'];
$nombre  = $usuario['nombre']  ?? ($usuario['nombres'] ?? '');
$rol     = $usuario['rol']     ?? 'cliente';
?>
<div class="page-toolbar">
    <a class="btn-back btn-back--sm" href="index.php?ruta=inicio" title="Volver al inicio">← Atrás</a>
</div>

<div class="page page-wide">
    <div class="cardbar">
        <div class="cardbar-left">
            <div class="brand-inline">
                <img class="logo-inline" src="assets/img/logo.png" alt="ECOPUNTOS">
                <div>
                    <div class="brandname">ECOPUNTOS</div>
                    <div class="brandsub">SUMA PUNTOS, RESTA IMPACTO</div>
                </div>
            </div>
        </div>
        <div class="cardbar-center">
            <?php if ($rol === 'admin'): ?>
                <span class="link-top muted">Panel Administrador</span>
            <?php elseif ($rol === 'recolector'): ?>
                <span class="link-top muted">Panel Recolector</span>
            <?php else: ?>
                <a class="link-top" href="index.php?ruta=reportes">Mis recolecciones</a>
            <?php endif; ?>
        </div>
        <div class="cardbar-right">
            <a class="link-top" href="index.php?ruta=perfil">Mi Perfil</a>
        </div>
    </div>

    <hr class="inner-divider">

    <?php if ($rol === 'admin'): ?>
        <!-- ADMIN -->
        <section class="dash-header">
            <div class="dash-title">Inicio</div>
            <div class="dash-sub">Hola, <?= htmlspecialchars($nombre) ?></div>
        </section>

        <section class="dashboard-grid">
            <a class="tile tile-center" href="index.php?ruta=admin_recolecciones">
                <div class="tile-ico">📦</div>
                <div class="tile-title">Recolecciones</div>
                <div class="tile-sub">Listado y estados</div>
            </a>

            <a class="tile tile-center" href="index.php?ruta=rutas">
                <div class="tile-ico">🗺️</div>
                <div class="tile-title">Rutas</div>
                <div class="tile-sub">Seguimiento y planificación</div>
            </a>

            <a class="tile tile-center" href="index.php?ruta=admin_usuarios">
                <div class="tile-ico">👥</div>
                <div class="tile-title">Usuarios</div>
                <div class="tile-sub">Altas y roles</div>
            </a>

            <!-- NUEVA tarjeta: Empresas -->
            <a class="tile tile-center" href="index.php?ruta=admin_empresas">
                <div class="tile-ico">🏭</div>
                <div class="tile-title">Empresas</div>
                <div class="tile-sub">Operadores y recolectores</div>
            </a>

            <a class="tile tile-center" href="index.php?ruta=admin_reportes">
                <div class="tile-ico">📊</div>
                <div class="tile-title">Reportes</div>
                <div class="tile-sub">Puntos, peso, cobertura</div>
            </a>
        </section>

        <div class="logo-mini-wrap">
            <img class="logo-mini" src="assets/img/logo.png" alt="logo">
        </div>
        <div class="dash-actions">
            <a class="btn btn-primary" href="index.php?ruta=salir">Cerrar sesión</a>
        </div>

    <?php elseif ($rol === 'recolector'): ?>
        <!-- RECOLECTOR -->
        <section class="dash-header">
            <div class="dash-title">Inicio</div>
            <div class="dash-sub">Hola, <?= htmlspecialchars($nombre) ?></div>
        </section>

        <section class="dashboard-grid">
            <a class="tile tile-center" href="index.php?ruta=recolector_recolecciones">
                <div class="tile-ico">📝</div>
                <div class="tile-title">Mis recolecciones</div>
                <div class="tile-sub">Asignadas y realizadas</div>
            </a>

            <a class="tile tile-center" href="index.php?ruta=rutas">
                <div class="tile-ico">📍</div>
                <div class="tile-title">Mi ruta de hoy</div>
                <div class="tile-sub">Secuencia y turnos</div>
            </a>

            <a class="tile tile-center" href="index.php?ruta=recolector_registro">
                <div class="tile-ico">⚖️</div>
                <div class="tile-title">Registrar peso</div>
                <div class="tile-sub">Carga de kilos y evidencia</div>
            </a>

            <a class="tile tile-center" href="index.php?ruta=pqrs">
                <div class="tile-ico">❓</div>
                <div class="tile-title">PQRS</div>
                <div class="tile-sub">Reportar novedades</div>
            </a>
        </section>

        <div class="logo-mini-wrap">
            <img class="logo-mini" src="assets/img/logo.png" alt="logo">
        </div>
        <div class="dash-actions">
            <a class="btn btn-primary" href="index.php?ruta=salir">Cerrar sesión</a>
        </div>

    <?php else: ?>
        <!-- CLIENTE -->
        <section class="dash-header">
            <div class="dash-title">Inicio</div>
            <div class="dash-sub">Hola, <?= htmlspecialchars($nombre) ?></div>
        </section>

        <section class="dashboard-grid">
            <a class="tile tile-center" href="index.php?ruta=programar">
                <div class="tile-ico">🚚</div>
                <div class="tile-title">Programar Recolección</div>
                <div class="tile-sub">Agenda la recogida de tus residuos</div>
            </a>

            <a class="tile tile-center" href="index.php?ruta=rutas">
                <div class="tile-ico">📍</div>
                <div class="tile-title">Rutas en Tiempo Real</div>
                <div class="tile-sub">Sigue la ruta de tu recolector</div>
            </a>

            <a class="tile tile-center" href="index.php?ruta=canjear">
                <div class="tile-ico">🎁</div>
                <div class="tile-title">Canjear Puntos</div>
                <div class="tile-sub">Beneficios en marcas aliadas</div>
            </a>

            <a class="tile tile-center" href="index.php?ruta=pqrs">
                <div class="tile-ico">❓</div>
                <div class="tile-title">PQRS</div>
                <div class="tile-sub">Quejas, peticiones y sugerencias</div>
            </a>
        </section>

        <div class="logo-mini-wrap">
            <img class="logo-mini" src="assets/img/logo.png" alt="logo">
        </div>
        <div class="dash-actions">
            <a class="btn btn-primary" href="index.php?ruta=salir">Cerrar Sesión</a>
        </div>
    <?php endif; ?>
</div>