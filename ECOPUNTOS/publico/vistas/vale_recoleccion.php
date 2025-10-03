<?php
if (!isset($_SESSION['usuario'])) {
    header('Location: index.php?ruta=login');
    exit;
}
$uid = (int)$_SESSION['usuario']['id'];
$id  = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$q = $mysqli->prepare("
SELECT r.id, r.fecha_programada, r.hora_turno, r.direccion_servicio, r.peso_kg, r.estado, r.observaciones,
       u.nombres, u.apellidos, u.correo, u.telefono, u.whatsapp, u.ciudad, u.barrio, u.direccion,
       e.nombre AS empresa, e.ciudad_base AS empresa_ciudad,
       rt.nombre AS tipo
FROM recolecciones r
JOIN usuarios u ON u.id = r.usuario_id
JOIN empresas e ON e.id = r.empresa_id
JOIN residuo_tipos rt ON rt.id = r.tipo_id
WHERE r.id=? AND r.usuario_id=?");
$q->bind_param('ii', $id, $uid);
$q->execute();
$rec = $q->get_result()->fetch_assoc();

if (!$rec) {
    echo '<div class="page page-narrow"><div class="card"><div class="card-title">Vale no encontrado</div><a class="btn btn-outline" href="index.php?ruta=programar">Volver</a></div></div>';
    return;
}

// formateo
$fecha = date('d/m/Y', strtotime($rec['fecha_programada']));
$hh = floor($rec['hora_turno'] / 60);
$mm = $rec['hora_turno'] % 60;
$hora = sprintf('%02d:%02d', $hh, $mm);
?>
<div class="page-toolbar">
    <a class="btn-back btn-back--sm" href="index.php?ruta=programar">← Programar otra</a>
</div>

<div class="page page-narrow">
    <div class="card">
        <div class="card-title">Recolección programada</div>
        <p>Tu recolección se ha programado correctamente. Conserva este vale.</p>

        <h3>Detalles</h3>
        <ul>
            <li><b>Vale Nº:</b> <?= (int)$rec['id'] ?></li>
            <li><b>Fecha:</b> <?= htmlspecialchars($fecha) ?></li>
            <li><b>Hora preferida:</b> <?= htmlspecialchars($hora) ?></li>
            <li><b>Empresa:</b> <?= htmlspecialchars($rec['empresa']) ?> (<?= htmlspecialchars($rec['empresa_ciudad']) ?>)</li>
            <li><b>Tipo de recolección:</b> <?= htmlspecialchars($rec['tipo']) ?></li>
            <li><b>Dirección del servicio:</b> <?= htmlspecialchars($rec['direccion_servicio']) ?></li>
            <?php if ($rec['peso_kg'] !== null): ?>
                <li><b>Peso aproximado:</b> <?= (float)$rec['peso_kg'] ?> kg</li>
            <?php endif; ?>
            <?php if ($rec['observaciones']): ?>
                <li><b>Notas:</b> <?= htmlspecialchars($rec['observaciones']) ?></li>
            <?php endif; ?>
            <li><b>Estado:</b> <?= htmlspecialchars(ucfirst($rec['estado'])) ?></li>
        </ul>

        <h3>Datos del usuario</h3>
        <ul>
            <li><b>Nombre:</b> <?= htmlspecialchars($rec['nombres'] . ' ' . $rec['apellidos']) ?></li>
            <li><b>Correo:</b> <?= htmlspecialchars($rec['correo']) ?></li>
            <?php if ($rec['telefono']) : ?><li><b>Teléfono:</b> <?= htmlspecialchars($rec['telefono']) ?></li><?php endif; ?>
            <?php if ($rec['whatsapp']) : ?><li><b>WhatsApp:</b> <?= htmlspecialchars($rec['whatsapp']) ?></li><?php endif; ?>
            <?php if ($rec['ciudad'] || $rec['barrio']) : ?>
                <li><b>Ciudad/Barrio:</b> <?= htmlspecialchars(trim(($rec['ciudad'] ?? '') . ' ' . ($rec['barrio'] ?? ''))) ?></li>
            <?php endif; ?>
            <?php if ($rec['direccion']) : ?><li><b>Dirección registrada:</b> <?= htmlspecialchars($rec['direccion']) ?></li><?php endif; ?>
        </ul>

        <div class="profile-cta">
            <button class="btn btn-outline" onclick="window.print()">Imprimir / Guardar PDF</button>
        </div>
    </div>
</div>