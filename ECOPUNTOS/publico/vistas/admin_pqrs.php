<?php
// publico/vistas/admin_pqrs.php
require_once __DIR__ . '/../includes/config.php';
if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
    header('Location: index.php?ruta=login');
    exit;
}

$estado = $_GET['estado'] ?? 'pendiente';
if (!in_array($estado, ['pendiente', 'resuelta'], true)) $estado = 'pendiente';

$sql = "SELECT p.id, p.tipo, p.asunto, p.mensaje, p.estado, p.creado_en, p.respuesta, p.resuelto_en,
               u.nombres, u.apellidos, u.correo, u.telefono, u.whatsapp, u.ciudad, u.barrio
        FROM pqrs p
        JOIN usuarios u ON u.id = p.usuario_id
        WHERE p.estado=?";
$st = $mysqli->prepare($sql);
$st->bind_param('s', $estado);
$st->execute();
$rs = $st->get_result();
?>
<div class="page-toolbar">
    <a class="btn-back btn-back--sm" href="index.php?ruta=dashboard">← Atrás</a>
</div>

<div class="page page-wide">
    <div class="cardbar">
        <div class="cardbar-left">
            <div class="brand-inline">
                <img class="logo-inline" src="assets/img/logo.png" alt="">
                <div>
                    <div class="brandname">ECOPUNTOS</div>
                    <div class="brandsub">PQRS</div>
                </div>
            </div>
        </div>
        <div class="cardbar-right">
            <a class="link-top <?= $estado === 'pendiente' ? 'muted' : '' ?>" href="index.php?ruta=admin_pqrs&estado=pendiente">Pendientes</a> &nbsp;|&nbsp;
            <a class="link-top <?= $estado === 'resuelta' ? 'muted' : '' ?>" href="index.php?ruta=admin_pqrs&estado=resuelta">Resueltas</a>
        </div>
    </div>
    <hr class="inner-divider">

    <div class="card" style="overflow:auto">
        <div class="card-title">Listado de PQRS (<?= htmlspecialchars($estado) ?>)</div>
        <table style="width:100%; border-collapse:collapse">
            <thead>
                <tr style="border-bottom:1px solid #cfd8cf">
                    <th style="padding:6px;text-align:left">#</th>
                    <th style="padding:6px;text-align:left">Fecha</th>
                    <th style="padding:6px;text-align:left">Usuario</th>
                    <th style="padding:6px;text-align:left">Contacto</th>
                    <th style="padding:6px;text-align:left">Tipo</th>
                    <th style="padding:6px;text-align:left">Asunto</th>
                    <th style="padding:6px;text-align:left">Mensaje</th>
                    <?php if ($estado === 'resuelta'): ?>
                        <th style="padding:6px;text-align:left">Respuesta</th>
                        <th style="padding:6px;text-align:left">Resuelto en</th>
                    <?php endif; ?>
                    <th style="padding:6px;text-align:left">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php $i = 1;
                while ($p = $rs->fetch_assoc()): ?>
                    <tr style="border-top:1px solid #eef3ee">
                        <td style="padding:6px"><?= $i++ ?></td>
                        <td style="padding:6px"><?= htmlspecialchars($p['creado_en']) ?></td>
                        <td style="padding:6px"><?= htmlspecialchars($p['nombres'] . ' ' . $p['apellidos']) ?></td>
                        <td style="padding:6px">
                            <?= htmlspecialchars($p['correo'] ?: '—') ?><br>
                            <?= htmlspecialchars($p['telefono'] ?: '—') ?> / <?= htmlspecialchars($p['whatsapp'] ?: '—') ?>
                        </td>
                        <td style="padding:6px"><?= htmlspecialchars($p['tipo']) ?></td>
                        <td style="padding:6px"><?= htmlspecialchars($p['asunto']) ?></td>
                        <td style="padding:6px; white-space:pre-wrap"><?= htmlspecialchars($p['mensaje']) ?></td>
                        <?php if ($estado === 'resuelta'): ?>
                            <td style="padding:6px; white-space:pre-wrap"><?= htmlspecialchars($p['respuesta'] ?: '—') ?></td>
                            <td style="padding:6px"><?= htmlspecialchars($p['resuelto_en'] ?: '—') ?></td>
                        <?php endif; ?>
                        <td style="padding:6px">
                            <a class="btn btn-outline" href="index.php?ruta=reporte_pqrs&id=<?= $p['id'] ?>">Imprimir</a>
                        </td>
                    </tr>
                <?php endwhile;
                if ($i === 1): ?>
                    <tr>
                        <td colspan="10" style="padding:10px;color:#667">No hay PQRS en este estado.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>