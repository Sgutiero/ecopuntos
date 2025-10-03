<?php
if (!isset($_SESSION['usuario'])) {
    header('Location: index.php?ruta=login');
    exit;
}
$yo = $_SESSION['usuario'];
if (($yo['rol'] ?? '') !== 'recolector') {
    header('Location: index.php?ruta=inicio');
    exit;
}

$uid    = (int)($yo['id'] ?? 0);
$empId  = (int)($yo['empresa_id'] ?? 0);

function puntos_por_peso(mysqli $db, $kg)
{
    $kg = max(0, (float)$kg);
    $cfg = $db->query("SELECT puntos_por_kg FROM puntos_config WHERE id=1")->fetch_assoc();
    $ppk = (int)($cfg['puntos_por_kg'] ?? 50);
    return (int)round($kg * $ppk);
}

/* Acciones POST */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'en_ruta') {
        $id = (int)($_POST['id'] ?? 0);
        $st = $mysqli->prepare("UPDATE recolecciones SET estado='en_ruta' WHERE id=? AND empresa_id=? AND estado='programada'");
        $st->bind_param('ii', $id, $empId);
        $st->execute();
        $st->close();
    }

    if ($accion === 'completar') {
        $id    = (int)($_POST['id'] ?? 0);
        $peso  = (float)($_POST['peso_kg'] ?? 0);
        $balde = isset($_POST['intercambio_balde']) ? 1 : 0;

        /* Tomamos usuario para abonar puntos */
        $rec = $mysqli->query("SELECT usuario_id FROM recolecciones WHERE id={$id} AND empresa_id={$empId}")->fetch_assoc();
        if ($rec) {
            $usuario_id = (int)$rec['usuario_id'];
            $puntos     = puntos_por_peso($mysqli, $peso);

            $st = $mysqli->prepare("UPDATE recolecciones
                              SET estado='completada', peso_kg=?, puntos=?, intercambio_balde=?
                              WHERE id=? AND empresa_id=?");
            $st->bind_param('diiii', $peso, $puntos, $balde, $id, $empId);
            $st->execute();
            $st->close();

            /* Movimiento de puntos */
            $saldoPrev = $mysqli->query("SELECT COALESCE(SUM(CASE WHEN tipo='abono' THEN puntos WHEN tipo='canje' THEN -puntos ELSE 0 END),0) AS s
                                   FROM puntos_movimientos WHERE usuario_id={$usuario_id}")
                ->fetch_assoc()['s'] ?? 0;
            $saldoPost = (int)$saldoPrev + (int)$puntos;
            $ins = $mysqli->prepare("INSERT INTO puntos_movimientos(usuario_id,recoleccion_id,tipo,puntos,saldo_posterior) VALUES(?,?,'abono',?,?)");
            $ins->bind_param('iisi', $usuario_id, $id, $puntos, $saldoPost);
            $ins->execute();
            $ins->close();
        }
    }

    header('Location: index.php?ruta=recolector');
    exit;
}

/* Consultar agenda del recolector */
$agenda = $mysqli->query("
  SELECT r.id, r.fecha_programada, r.hora_turno, r.estado, r.direccion_servicio,
         u.nombres, u.apellidos, rt.nombre AS tipo, rs.nombre AS subtipo,
         r.peso_kg, r.puntos, r.intercambio_balde
  FROM recolecciones r
  JOIN usuarios u    ON u.id=r.usuario_id
  JOIN residuo_tipos rt ON rt.id=r.tipo_id
  LEFT JOIN residuo_subtipos rs ON rs.id=r.subtipo_id
  WHERE r.empresa_id={$empId}
    AND r.fecha_programada BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 3 DAY)
  ORDER BY r.fecha_programada, r.hora_turno, r.id
");
?>
<div class="page-toolbar">
    <a class="btn-back btn-back--sm" href="index.php?ruta=inicio">← Atrás</a>
</div>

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
        <div class="cardbar-center"><span class="link-top muted">Panel Recolector</span></div>
        <div class="cardbar-right"><a class="link-top" href="index.php?ruta=perfil">Mi Perfil</a></div>
    </div>

    <hr class="inner-divider">
    <div class="card">
        <div class="card-title">Agenda (hoy y próximos 3 días)</div>
        <div style="overflow:auto">
            <table style="width:100%; border-collapse:collapse">
                <thead>
                    <tr style="border-bottom:1px solid #cfd8cf; text-align:left">
                        <th style="padding:6px">Fecha</th>
                        <th style="padding:6px">Turno</th>
                        <th style="padding:6px">Usuario</th>
                        <th style="padding:6px">Tipo</th>
                        <th style="padding:6px">Dirección</th>
                        <th style="padding:6px">Estado</th>
                        <th style="padding:6px">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($r = $agenda->fetch_assoc()): ?>
                        <tr style="border-top:1px solid #eee">
                            <td style="padding:6px"><?= htmlspecialchars($r['fecha_programada']) ?></td>
                            <td style="padding:6px"><?= $r['hora_turno'] ? (int)$r['hora_turno'] : '-' ?></td>
                            <td style="padding:6px"><?= htmlspecialchars($r['nombres'] . ' ' . $r['apellidos']) ?></td>
                            <td style="padding:6px"><?= htmlspecialchars($r['tipo'] . ($r['subtipo'] ? ' / ' . $r['subtipo'] : '')) ?></td>
                            <td style="padding:6px"><?= htmlspecialchars($r['direccion_servicio'] ?? '') ?></td>
                            <td style="padding:6px"><?= htmlspecialchars($r['estado']) ?></td>
                            <td style="padding:6px; white-space:nowrap">
                                <?php if ($r['estado'] === 'programada'): ?>
                                    <form method="post" style="display:inline">
                                        <input type="hidden" name="accion" value="en_ruta">
                                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                        <button class="btn btn-outline" type="submit">En ruta</button>
                                    </form>
                                <?php endif; ?>

                                <?php if (in_array($r['estado'], ['programada', 'en_ruta'])): ?>
                                    <details style="display:inline-block; margin-left:6px">
                                        <summary class="btn btn-primary" style="display:inline-block; cursor:pointer">Completar</summary>
                                        <form method="post" style="margin-top:6px">
                                            <input type="hidden" name="accion" value="completar">
                                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                            <div class="form-label">Peso (Kg)</div>
                                            <input name="peso_kg" type="number" step="0.01" min="0" required value="<?= htmlspecialchars($r['peso_kg'] ?? '') ?>">
                                            <div class="chk" style="margin-top:6px">
                                                <input id="b<?= (int)$r['id'] ?>" type="checkbox" name="intercambio_balde" <?= $r['intercambio_balde'] ? 'checked' : '' ?>>
                                                <label for="b<?= (int)$r['id'] ?>">Intercambio de balde</label>
                                            </div>
                                            <button class="btn btn-primary" type="submit" style="margin-top:6px">Guardar</button>
                                        </form>
                                    </details>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>