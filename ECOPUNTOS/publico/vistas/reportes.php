<?php
if (!isset($_SESSION['usuario'])) {
    header('Location: index.php?ruta=login');
    exit;
}
$uid = $_SESSION['usuario']['id'];
$q = $mysqli->prepare("SELECT r.id, r.fecha_programada, t.nombre AS tipo, r.peso_kg, r.puntos, r.estado
                       FROM recolecciones r
                       JOIN residuo_tipos t ON t.id=r.tipo_id
                       WHERE r.usuario_id=? ORDER BY r.fecha_programada DESC, r.id DESC");
$q->bind_param('i', $uid);
$q->execute();
$rows = $q->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<div class="page">
    <?php include __DIR__ . '/../includes/brand_block.php'; ?>

    <section class="login-wrap">
        <h1>Mis recolecciones</h1>

        <?php if (!$rows): ?>
            <p style="text-align:center">Aún no tienes recolecciones.</p>
        <?php else: ?>
            <div style="margin-top:8px">
                <table style="width:100%; border-collapse:collapse">
                    <thead>
                        <tr>
                            <th style="text-align:left; border-bottom:1px solid #cfd8cf; padding:6px">Fecha</th>
                            <th style="text-align:left; border-bottom:1px solid #cfd8cf; padding:6px">Tipo</th>
                            <th style="text-align:right; border-bottom:1px solid #cfd8cf; padding:6px">Peso (kg)</th>
                            <th style="text-align:right; border-bottom:1px solid #cfd8cf; padding:6px">Puntos</th>
                            <th style="text-align:left; border-bottom:1px solid #cfd8cf; padding:6px">Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr>
                                <td style="padding:6px"><?= htmlspecialchars($r['fecha_programada']) ?></td>
                                <td style="padding:6px"><?= htmlspecialchars($r['tipo']) ?></td>
                                <td style="padding:6px; text-align:right"><?= htmlspecialchars($r['peso_kg'] ?? '-') ?></td>
                                <td style="padding:6px; text-align:right"><?= htmlspecialchars($r['puntos'] ?? '-') ?></td>
                                <td style="padding:6px"><?= htmlspecialchars($r['estado']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>