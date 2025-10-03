<?php
// publico/vistas/admin_recolecciones.php
require_once __DIR__ . '/../includes/config.php';
if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
    header('Location: index.php?ruta=login');
    exit;
}

function fmt_hora($slot)
{
    if ($slot === null || $slot === '' || !is_numeric($slot)) return '—';
    // almacenamos minutos desde 00:00 o bloques de 5 min; ajusta si lo guardas diferente:
    $m = (int)$slot;
    $h = floor($m / 60);
    $min = $m % 60;
    return sprintf('%02d:%02d', $h, $min);
}

$cond  = [];
$param = [];
$sql = "SELECT r.id, r.fecha_programada, r.hora_turno, r.modalidad, r.estado,
               r.direccion_servicio, r.peso_kg, r.puntos,
               u.nombres, u.apellidos, u.telefono, u.whatsapp, u.ciudad, u.barrio,
               e.nombre AS empresa, t.nombre AS tipo, l.nombre AS localidad
        FROM recolecciones r
        JOIN usuarios u   ON u.id = r.usuario_id
        JOIN empresas e   ON e.id = r.empresa_id
        JOIN residuo_tipos t ON t.id = r.tipo_id
        LEFT JOIN localidades l ON l.id = r.localidad_id";

if (!empty($_GET['estado'])) {
    $cond[] = "r.estado = ?";
    $param[] = $_GET['estado'];
}
if (!empty($_GET['empresa_id']) && ctype_digit($_GET['empresa_id'])) {
    $cond[] = "r.empresa_id = ?";
    $param[] = $_GET['empresa_id'];
}
if (!empty($_GET['desde'])) {
    $cond[] = "r.fecha_programada >= ?";
    $param[] = $_GET['desde'];
}
if (!empty($_GET['hasta'])) {
    $cond[] = "r.fecha_programada <= ?";
    $param[] = $_GET['hasta'];
}
if ($cond) {
    $sql .= " WHERE " . implode(" AND ", $cond);
}
$sql .= " ORDER BY r.fecha_programada DESC, r.id DESC";

$st = $mysqli->prepare($sql);
if ($param) {
    $types = str_repeat('s', count($param));
    $st->bind_param($types, ...$param);
}
$st->execute();
$rs = $st->get_result();

// Empresas para filtro
$emp = $mysqli->query("SELECT id, nombre FROM empresas ORDER BY nombre")->fetch_all(MYSQLI_ASSOC);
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
                    <div class="brandsub">SUMA PUNTOS, RESTA IMPACTO</div>
                </div>
            </div>
        </div>
        <div class="cardbar-center"><span class="link-top muted">Recolecciones</span></div>
        <div class="cardbar-right"><a class="link-top" href="index.php?ruta=admin_reportes">Reportes</a></div>
    </div>

    <hr class="inner-divider">

    <!-- Filtros rápidos -->
    <form class="form-grid" method="get" action="index.php">
        <input type="hidden" name="ruta" value="admin_recolecciones">
        <div>
            <label class="form-label">Desde</label>
            <input type="date" name="desde" value="<?= htmlspecialchars($_GET['desde'] ?? '') ?>">
        </div>
        <div>
            <label class="form-label">Hasta</label>
            <input type="date" name="hasta" value="<?= htmlspecialchars($_GET['hasta'] ?? '') ?>">
        </div>
        <div>
            <label class="form-label">Empresa</label>
            <select name="empresa_id">
                <option value="">(todas)</option>
                <?php foreach ($emp as $e): ?>
                    <option value="<?= $e['id'] ?>" <?= (($_GET['empresa_id'] ?? '') == $e['id'] ? 'selected' : '') ?>>
                        <?= htmlspecialchars($e['nombre']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="form-label">Estado</label>
            <select name="estado">
                <option value="">(todos)</option>
                <?php foreach (['programada', 'en_ruta', 'completada', 'cancelada', 'no_realizada'] as $est): ?>
                    <option value="<?= $est ?>" <?= (($_GET['estado'] ?? '') == $est ? 'selected' : '') ?>>
                        <?= ucfirst(str_replace('_', ' ', $est)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-full">
            <button class="btn btn-primary">Aplicar filtros</button>
            <a class="btn btn-outline" href="index.php?ruta=admin_recolecciones">Limpiar</a>
        </div>
    </form>

    <div class="card" style="overflow:auto">
        <div class="card-title">Listado</div>
        <table style="width:100%; border-collapse:collapse">
            <thead>
                <tr style="border-bottom:1px solid #cfd8cf">
                    <th style="text-align:left;padding:6px">#</th>
                    <th style="text-align:left;padding:6px">Fecha</th>
                    <th style="text-align:left;padding:6px">Hora</th>
                    <th style="text-align:left;padding:6px">Usuario</th>
                    <th style="text-align:left;padding:6px">Tel / Whats</th>
                    <th style="text-align:left;padding:6px">Ciudad / Localidad / Barrio</th>
                    <th style="text-align:left;padding:6px">Dirección del servicio</th>
                    <th style="text-align:left;padding:6px">Empresa</th>
                    <th style="text-align:left;padding:6px">Tipo</th>
                    <th style="text-align:right;padding:6px">Peso (kg)</th>
                    <th style="text-align:right;padding:6px">Puntos</th>
                    <th style="text-align:left;padding:6px">Estado</th>
                    <th style="text-align:left;padding:6px">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php $i = 1;
                while ($r = $rs->fetch_assoc()): ?>
                    <tr style="border-top:1px solid #eef3ee">
                        <td style="padding:6px"><?= $i++ ?></td>
                        <td style="padding:6px"><?= htmlspecialchars($r['fecha_programada']) ?></td>
                        <td style="padding:6px"><?= fmt_hora($r['hora_turno']) ?></td>
                        <td style="padding:6px"><?= htmlspecialchars($r['nombres'] . ' ' . $r['apellidos']) ?></td>
                        <td style="padding:6px"><?= htmlspecialchars($r['telefono'] ?: $r['whatsapp'] ?: '—') ?></td>
                        <td style="padding:6px">
                            <?= htmlspecialchars(($r['ciudad'] ?: '—')) ?> /
                            <?= htmlspecialchars(($r['localidad'] ?: '—')) ?> /
                            <?= htmlspecialchars(($r['barrio'] ?: '—')) ?>
                        </td>
                        <td style="padding:6px"><?= htmlspecialchars($r['direccion_servicio'] ?: '—') ?></td>
                        <td style="padding:6px"><?= htmlspecialchars($r['empresa']) ?></td>
                        <td style="padding:6px"><?= htmlspecialchars($r['tipo']) ?></td>
                        <td style="padding:6px;text-align:right"><?= $r['peso_kg'] !== null ? number_format($r['peso_kg'], 2) : '—' ?></td>
                        <td style="padding:6px;text-align:right"><?= $r['puntos'] !== null ? number_format($r['puntos']) : '—' ?></td>
                        <td style="padding:6px"><?= htmlspecialchars($r['estado']) ?></td>
                        <td style="padding:6px">
                            <a class="btn btn-outline" href="index.php?ruta=reporte_recolecciones&id=<?= $r['id'] ?>">Imprimir</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
                <?php if ($i === 1): ?>
                    <tr>
                        <td colspan="13" style="padding:10px;color:#667">No hay registros.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>