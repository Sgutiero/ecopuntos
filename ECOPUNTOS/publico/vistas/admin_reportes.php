<?php
if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
    header('Location: index.php?ruta=login');
    exit;
}
$usuarios = (int)$mysqli->query("SELECT COUNT(*) c FROM usuarios WHERE rol <> 'admin'")->fetch_assoc()['c'];
$recs     = (int)$mysqli->query("SELECT COUNT(*) c FROM recolecciones")->fetch_assoc()['c'];
$pend     = (int)$mysqli->query("SELECT COUNT(*) c FROM pqrs WHERE estado='pendiente'")->fetch_assoc()['c'];
$res      = (int)$mysqli->query("SELECT COUNT(*) c FROM pqrs WHERE estado='resuelto'")->fetch_assoc()['c'];
?>
<div class="page-toolbar"><a class="btn-back btn-back--sm" href="index.php?ruta=dashboard">← Atrás</a></div>

<div class="page page-wide">
    <div class="cardbar">
        <div class="cardbar-left">
            <div class="brand-inline">
                <img class="logo-inline" src="assets/img/logo.png" alt="">
                <div>
                    <div class="brandname">ECOPUNTOS</div>
                    <div class="brandsub">SUMA PUNTOS, RESTA IMPACTO</div>
                </div>
            </div>
        </div>
        <div class="cardbar-center"><span class="link-top muted">Reportes</span></div>
        <div class="cardbar-right"><a class="link-top" href="index.php?ruta=perfil">Mi Perfil</a></div>
    </div>

    <hr class="inner-divider">
    <h1 class="dash-title" style="margin-top:0">Indicadores</h1>

    <section class="dashboard-grid">
        <a class="tile tile-center" href="index.php?ruta=reporte_usuarios">
            <div class="tile-ico">👥</div>
            <div class="tile-title">Usuarios</div>
            <div class="tile-sub"><?= $usuarios ?></div>
        </a>
        <a class="tile tile-center" href="index.php?ruta=reporte_recolecciones">
            <div class="tile-ico">🚚</div>
            <div class="tile-title">Recolecciones</div>
            <div class="tile-sub"><?= $recs ?></div>
        </a>
        <a class="tile tile-center" href="index.php?ruta=reporte_pqrs_pendientes">
            <div class="tile-ico">❓</div>
            <div class="tile-title">PQRS Pendientes</div>
            <div class="tile-sub"><?= $pend ?></div>
        </a>
        <a class="tile tile-center" href="index.php?ruta=reporte_pqrs_resueltas">
            <div class="tile-ico">✅</div>
            <div class="tile-title">PQRS Resueltas</div>
            <div class="tile-sub"><?= $res ?></div>
        </a>
    </section>
</div>