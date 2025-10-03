<?php
// publico/vistas/recolector_registro.php
if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'recolector') {
    header('Location: index.php?ruta=login');
    exit;
}
$empresa_id = (int)($_SESSION['usuario']['empresa_id'] ?? 0);
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

/* Cargar recolección */
$st = $mysqli->prepare("
   SELECT r.id, r.usuario_id, r.empresa_id, r.estado, r.fecha_programada, r.tipo_id,
          u.nombres, u.apellidos, u.whatsapp, u.telefono
   FROM recolecciones r
   JOIN usuarios u ON u.id=r.usuario_id
   WHERE r.id=? AND r.empresa_id=?
");
$st->bind_param('ii', $id, $empresa_id);
$st->execute();
$rc = $st->get_result()->fetch_assoc();
if (!$rc) {
    echo '<div class="page"><div class="card"><div class="card-title">No encontrada</div>La recolección no existe o no pertenece a tu empresa.</div></div>';
    return;
}

/* Guardar */
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $peso    = isset($_POST['peso_kg']) ? (float)$_POST['peso_kg'] : null;
    $estado  = $_POST['estado'] ?? 'completada'; // completada | no_realizada | cancelada
    if (!in_array($estado, ['completada', 'no_realizada', 'cancelada', 'en_ruta', 'programada'], true)) {
        $estado = 'completada';
    }

    if ($estado === 'completada' && ($peso === null || $peso <= 0)) {
        $msg = 'Para completar, ingresa un peso mayor a 0.';
    } else {
        $st = $mysqli->prepare("UPDATE recolecciones SET peso_kg=?, estado=?, actualizado_en=NOW() WHERE id=? AND empresa_id=?");
        if ($estado === 'completada') {
            $st->bind_param('dsii', $peso, $estado, $id, $empresa_id);
        } else {
            $peso = null;
            $st->bind_param('dsii', $peso, $estado, $id, $empresa_id);
        }
        $st->execute();
        header('Location: index.php?ruta=recolector_recolecciones&f=hoy');
        exit;
    }
}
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
        <div class="cardbar-center"><span class="link-top muted">Registrar peso</span></div>
        <div class="cardbar-right"><a class="link-top" href="index.php?ruta=recolector_recolecciones">Volver</a></div>
    </div>

    <hr class="inner-divider">

    <div class="card">
        <div class="card-title">Recolección #<?= (int)$rc['id'] ?> — <?= htmlspecialchars($rc['nombres'] . ' ' . $rc['apellidos']) ?></div>

        <?php if ($msg): ?>
            <div style="padding:10px; border:1px solid #e8b6b6; background:#fff5f5; border-radius:10px; margin-bottom:10px; color:#a33;">
                <?= htmlspecialchars($msg) ?>
            </div>
        <?php endif; ?>

        <form method="post" class="prog-form">
            <div class="form-row">
                <div class="form-col">
                    <label class="form-label">Fecha programada</label>
                    <input type="text" value="<?= htmlspecialchars($rc['fecha_programada']) ?>" disabled>
                </div>
                <div class="form-col">
                    <label class="form-label">Estado actual</label>
                    <input type="text" value="<?= htmlspecialchars($rc['estado']) ?>" disabled>
                </div>
            </div>

            <div class="form-row">
                <div class="form-col">
                    <label class="form-label">Peso (kg)</label>
                    <input type="number" name="peso_kg" step="0.01" min="0" placeholder="0.00">
                </div>
                <div class="form-col">
                    <label class="form-label">Nuevo estado</label>
                    <select name="estado">
                        <option value="completada">Completada</option>
                        <option value="no_realizada">No realizada</option>
                        <option value="cancelada">Cancelada</option>
                    </select>
                </div>
            </div>

            <div class="profile-cta">
                <button class="btn btn-primary" type="submit">Guardar</button>
            </div>
        </form>
    </div>
</div>