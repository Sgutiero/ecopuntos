<?php
// publico/vistas/canjear.php
if (!isset($_SESSION['usuario'])) {
    header('Location: index.php?ruta=login');
    exit;
}
require_once __DIR__ . '/../includes/config.php';

$uid = (int)($_SESSION['usuario']['id'] ?? 0);

/* Saldo de puntos (usa movimientos si existen; si no, 0) */
$saldo = 0;
$rs = $mysqli->query("SELECT COALESCE(MAX(saldo_posterior),0) AS s FROM puntos_movimientos WHERE usuario_id=" . $uid);
if ($r = $rs->fetch_assoc()) $saldo = (int)$r['s'];
$rs->close();

/* Catálogo (puedes reemplazar por tabla tiendas/premios si tienes una) */
$catalogo = [
    ['id' => 1, 'titulo' => 'Bono $20.000',       'tienda' => 'Tienda Eco', 'costo' => 800],
    ['id' => 2, 'titulo' => 'Termo Reutilizable', 'tienda' => 'EcoBrand',   'costo' => 1200],
];
?>
<div class="page-toolbar">
    <a class="btn-back btn-back--sm" href="index.php?ruta=inicio">← Atrás</a>
</div>

<div class="page page-wide">
    <div class="cardbar">
        <div class="cardbar-left">
            <div class="brand-inline"><img class="logo-inline" src="assets/img/logo.png" alt="">
                <div>
                    <div class="brandname">ECOPUNTOS</div>
                    <div class="brandsub">SUMA PUNTOS, RESTA IMPACTO</div>
                </div>
            </div>
        </div>
        <div class="cardbar-center"><span class="link-top muted">Canjear Puntos</span></div>
        <div class="cardbar-right"><a class="link-top" href="index.php?ruta=perfil">Mi Perfil</a></div>
    </div>

    <hr class="inner-divider">

    <?php if (!empty($_SESSION['flash'])): ?>
        <?php $f = $_SESSION['flash'];
        unset($_SESSION['flash']); ?>
        <div class="card" style="border-color:<?= $f['tipo'] === 'ok' ? '#2f6f2f' : '#d33' ?>">
            <div class="card-title"><?= $f['tipo'] === 'ok' ? 'Perfecto' : 'Atención' ?></div>
            <div><?= htmlspecialchars($f['msg']) ?></div>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-title">Catálogo de Premios</div>
        <div style="color:#466; margin-bottom:8px">Tienes <b><?= (int)$saldo ?></b> puntos disponibles</div>

        <div class="dashboard-grid">
            <?php foreach ($catalogo as $item): ?>
                <div class="tile tile-center">
                    <div class="tile-ico">🎁</div>
                    <div class="tile-title"><?= htmlspecialchars($item['titulo']) ?></div>
                    <div class="tile-sub"><?= htmlspecialchars($item['tienda']) ?><br><?= (int)$item['costo'] ?> pts</div>
                    <form method="post" action="index.php?ruta=hacer_canje" style="margin-top:8px">
                        <input type="hidden" name="tienda_id" value="<?= (int)$item['id'] ?>">
                        <input type="hidden" name="tienda_nombre" value="<?= htmlspecialchars($item['tienda']) ?>">
                        <input type="hidden" name="premio_titulo" value="<?= htmlspecialchars($item['titulo']) ?>">
                        <input type="hidden" name="costo_puntos" value="<?= (int)$item['costo'] ?>">
                        <button class="btn btn-primary" type="submit">Canjear</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>