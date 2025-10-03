<?php
if (!isset($_SESSION['usuario'])) {
    header('Location: index.php?ruta=login');
    exit;
}
$uid = (int)$_SESSION['usuario']['id'];

/* Usuario */
$u = $mysqli->prepare("SELECT nombres,apellidos,correo,tdoc,ndoc,ciudad,direccion,telefono,whatsapp,foto FROM usuarios WHERE id=?");
$u->bind_param('i', $uid);
$u->execute();
$usr = $u->get_result()->fetch_assoc();

/* Puntos */
$qp = $mysqli->prepare("SELECT COALESCE(SUM(CASE WHEN tipo='abono' THEN puntos WHEN tipo='canje' THEN -puntos WHEN tipo='ajuste' THEN puntos ELSE 0 END),0) AS saldo FROM puntos_movimientos WHERE usuario_id=?");
$qp->bind_param('i', $uid);
$qp->execute();
$saldo = (int)($qp->get_result()->fetch_assoc()['saldo'] ?? 0);

/* Historial corto */
$qr = $mysqli->prepare("
  SELECT r.fecha_programada, t.nombre AS tipo, r.peso_kg, r.puntos
  FROM recolecciones r
  JOIN residuo_tipos t ON t.id=r.tipo_id
  WHERE r.usuario_id=?
  ORDER BY r.fecha_programada DESC, r.id DESC
  LIMIT 3");
$qr->bind_param('i', $uid);
$qr->execute();
$hist = $qr->get_result()->fetch_all(MYSQLI_ASSOC);

function fecha_corta($f)
{
    static $m = [1 => 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
    [$y, $mm, $d] = explode('-', $f);
    return ltrim($d, '0') . " de " . $m[(int)$mm];
}
$iniciales = strtoupper(substr($usr['nombres'] ?? '', 0, 1) . substr($usr['apellidos'] ?? '', 0, 1));
?>
<div class="page-toolbar"><a class="btn-back btn-back--sm" href="index.php?ruta=dashboard">← Atrás</a></div>

<div class="page page-narrow">
    <div class="cardbar">
        <div class="cardbar-left">
            <div class="brand-inline">
                <img src="assets/img/logo.png" class="logo-inline" alt="ECOPUNTOS">
                <div>
                    <div class="brandname">ECOPUNTOS</div>
                    <div class="brandsub">SUMA PUNTOS, RESTA IMPACTO</div>
                </div>
            </div>
        </div>
        <div class="cardbar-center"><span class="link-top muted">Mi Perfil</span></div>
        <div class="cardbar-right"><a class="link-top" href="index.php?ruta=salir">Cerrar Sesión</a></div>
    </div>

    <hr class="inner-divider">

    <section class="profile-header">
        <div class="avatar-wrap">
            <?php if (!empty($usr['foto']) && file_exists(__DIR__ . '/../' . $usr['foto'])): ?>
                <img class="avatar" src="<?= htmlspecialchars($usr['foto']) ?>" alt="Foto">
            <?php else: ?>
                <div class="avatar-fallback"><?= htmlspecialchars($iniciales ?: 'U') ?></div>
            <?php endif; ?>
        </div>
        <div class="points-wrap">
            <div class="points-num"><?= number_format($saldo, 0, ',', '.') ?></div>
            <div class="points-label">Puntos Acumulados</div>
            <div class="hello">¡Hola, <?= htmlspecialchars($usr['nombres'] ?? '') ?>!</div>
        </div>
    </section>

    <section class="card info-card">
        <div class="card-title">Mi Información</div>
        <div class="info-grid">
            <div><strong>Correo:</strong> <?= htmlspecialchars($usr['correo'] ?? '') ?></div>
            <div><strong>Celular:</strong> <?= htmlspecialchars($usr['telefono'] ?? '') ?></div>
            <div><strong>Documento:</strong> <?= htmlspecialchars(($usr['tdoc'] ?? '') . ' ' . ($usr['ndoc'] ?? '')) ?></div>
            <div><strong>Ciudad:</strong> <?= htmlspecialchars($usr['ciudad'] ?? '') ?></div>
            <div class="grid-full"><strong>Dirección:</strong> <?= htmlspecialchars($usr['direccion'] ?? '') ?></div>
            <div class="grid-full"><strong>WhatsApp:</strong> <?= htmlspecialchars($usr['whatsapp'] ?? '') ?></div>
        </div>
    </section>

    <section class="card hist-card">
        <div class="card-title">Historial de mis Reciclajes</div>
        <?php if (!$hist): ?>
            <div class="empty">Aún no tienes recolecciones.</div>
        <?php else: ?>
            <div class="hist-grid">
                <?php foreach ($hist as $h): ?>
                    <div class="row-date"><?= fecha_corta($h['fecha_programada']) ?></div>
                    <div class="row-type"><?= htmlspecialchars($h['tipo']) ?></div>
                    <div class="row-kg"><?= $h['peso_kg'] !== null ? number_format($h['peso_kg'], 1, ',', '.') . ' kg' : '—' ?></div>
                    <div class="row-pts"><?= $h['puntos'] !== null ? '+' . (int)$h['puntos'] . ' Pts' : '—' ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <div class="profile-cta"><a class="btn btn-primary btn-lg" href="index.php?ruta=programar">Solicitudes de Recolección</a></div>
    <div class="profile-logout"><a class="link-top" href="index.php?ruta=salir">Cerrar Sesión</a></div>
</div>