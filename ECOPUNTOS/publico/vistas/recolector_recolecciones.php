<?php
// publico/vistas/recolector_recolecciones.php
if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'recolector') {
    header('Location: index.php?ruta=login');
    exit;
}
$uid        = (int)($_SESSION['usuario']['id'] ?? 0);
$empresa_id = (int)($_SESSION['usuario']['empresa_id'] ?? 0);
if ($empresa_id <= 0) {
    echo '<div class="page"><div class="card"><div class="card-title">Aviso</div>No hay empresa asociada a tu usuario. Pide a un administrador que te vincule a una empresa.</div></div>';
    return;
}

/* Acciones: poner en ruta */
if (isset($_POST['accion'], $_POST['id']) && $_POST['accion'] === 'en_ruta') {
    $id = (int)$_POST['id'];
    $st = $mysqli->prepare("UPDATE recolecciones SET estado='en_ruta', actualizado_en=NOW() WHERE id=? AND empresa_id=? AND estado IN('programada')");
    $st->bind_param('ii', $id, $empresa_id);
    $st->execute();
}

/* Filtros simples */
$hoy = date('Y-m-d');
$flt = $_GET['f'] ?? 'hoy'; // hoy | proximas | todas

$sqlWhere = "r.empresa_id={$empresa_id}";
if ($flt === 'hoy') {
    $sqlWhere .= " AND r.fecha_programada='{$hoy}'";
} elseif ($flt === 'proximas') {
    $sqlWhere .= " AND r.fecha_programada>'{$hoy}'";
}

$rs = $mysqli->query("
   SELECT r.id, r.fecha_programada, r.hora_turno, r.modalidad,
          r.estado, r.tipo_id, rt.nombre AS tipo_nombre,
          u.nombres, u.apellidos, r.direccion_servicio, r.peso_kg
   FROM recolecciones r
   JOIN usuarios u  ON u.id=r.usuario_id
   JOIN residuo_tipos rt ON rt.id=r.tipo_id
   WHERE {$sqlWhere}
   ORDER BY r.fecha_programada ASC, COALESCE(r.hora_turno, 99999) ASC, r.id ASC
");
?>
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
        <div class="cardbar-center"><span class="link-top muted">Panel Recolector</span></div>
        <div class="cardbar-right"><a class="link-top" href="index.php?ruta=dashboard">Inicio</a></div>
    </div>

    <hr class="inner-divider">

    <div class="card">
        <div class="card-title">Recolecciones (<?= htmlspecialchars(strtoupper($flt)) ?>)</div>
        <div style="margin-bottom:8px">
            <a class="btn btn-outline" href="index.php?ruta=recolector_recolecciones&f=hoy">Hoy</a>
            <a class="btn btn-outline" href="index.php?ruta=recolector_recolecciones&f=proximas">Próximas</a>
            <a class="btn btn-outline" href="index.php?ruta=recolector_recolecciones&f=todas">Todas</a>
        </div>

        <div style="overflow:auto">
            <table style="width:100%; border-collapse:collapse">
                <thead>
                    <tr style="text-align:left; border-bottom:1px solid #cfd8cf">
                        <th style="padding:6px">#</th>
                        <th style="padding:6px">Fecha</th>
                        <th style="padding:6px">Turno</th>
                        <th style="padding:6px">Usuario</th>
                        <th style="padding:6px">Dirección</th>
                        <th style="padding:6px">Tipo</th>
                        <th style="padding:6px">Modalidad</th>
                        <th style="padding:6px">Estado</th>
                        <th style="padding:6px">Peso</th>
                        <th style="padding:6px">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($r = $rs->fetch_assoc()): ?>
                        <tr style="border-top:1px solid #eee">
                            <td style="padding:6px"><?= (int)$r['id'] ?></td>
                            <td style="padding:6px"><?= htmlspecialchars($r['fecha_programada']) ?></td>
                            <td style="padding:6px"><?= $r['hora_turno'] !== null ? (int)$r['hora_turno'] : '-' ?></td>
                            <td style="padding:6px"><?= htmlspecialchars(trim(($r['nombres'] ?? '') . ' ' . ($r['apellidos'] ?? ''))) ?></td>
                            <td style="padding:6px"><?= htmlspecialchars($r['direccion_servicio'] ?? '-') ?></td>
                            <td style="padding:6px"><?= htmlspecialchars($r['tipo_nombre']) ?></td>
                            <td style="padding:6px"><?= htmlspecialchars($r['modalidad']) ?></td>
                            <td style="padding:6px"><strong><?= htmlspecialchars($r['estado']) ?></strong></td>
                            <td style="padding:6px; text-align:right"><?= $r['peso_kg'] !== null ? number_format((float)$r['peso_kg'], 2) : '-' ?></td>
                            <td style="padding:6px; white-space:nowrap">
                                <?php if ($r['estado'] === 'programada'): ?>
                                    <form method="post" style="display:inline">
                                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                        <input type="hidden" name="accion" value="en_ruta">
                                        <button class="btn btn-outline" type="submit">En ruta</button>
                                    </form>
                                <?php endif; ?>
                                <a class="btn btn-primary" href="index.php?ruta=recolector_registro&id=<?= (int)$r['id'] ?>">Registrar peso</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>