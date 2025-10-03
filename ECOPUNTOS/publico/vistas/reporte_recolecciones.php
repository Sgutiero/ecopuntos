<?php
// publico/vistas/reporte_recolecciones.php
if (!isset($_SESSION['usuario'])) {
    header('Location: index.php?ruta=login');
    exit;
}
require_once __DIR__ . '/../includes/config.php';

$empresa_id = isset($_GET['empresa_id']) ? (int)$_GET['empresa_id'] : 0;
$tipo_id    = isset($_GET['tipo_id']) ? (int)$_GET['tipo_id'] : 0;
$estado     = isset($_GET['estado']) ? trim($_GET['estado']) : '';
$f1         = isset($_GET['f1']) ? $_GET['f1'] : '';
$f2         = isset($_GET['f2']) ? $_GET['f2'] : '';

$cond = [];
$params = [];
if ($empresa_id > 0) {
    $cond[] = 'empresa_id = ?';
    $params[] = $empresa_id;
}
if ($tipo_id > 0) {
    $cond[] = 'tipo_nombre IN (SELECT nombre FROM residuo_tipos WHERE id=?)';
    $params[] = $tipo_id;
}
if ($estado !== '') {
    $cond[] = 'estado = ?';
    $params[] = $estado;
}
if ($f1 !== '' && $f2 !== '') {
    $cond[] = 'fecha_programada BETWEEN ? AND ?';
    $params[] = $f1;
    $params[] = $f2;
}

$where = $cond ? ('WHERE ' . implode(' AND ', $cond)) : '';

$sql = "SELECT * FROM vw_recolecciones_auditoria $where ORDER BY fecha_programada DESC, id DESC";
$st = $mysqli->prepare($sql);
if ($params) {
    $types = str_repeat('s', count($params));
    // corrige tipos
    foreach ($params as $i => $v) {
        if (is_int($v)) $types[$i] = 'i';
    }
    $st->bind_param($types, ...$params);
}
$st->execute();
$rs = $st->get_result();
$rows = $rs->fetch_all(MYSQLI_ASSOC);

// totales
$total_recs = count($rows);
$total_kg   = 0;
$total_pts = 0;
foreach ($rows as $r) {
    $total_kg += (float)$r['peso_kg'];
    $total_pts += (int)$r['puntos'];
}

?>
<div class="page-toolbar">
    <a class="btn-back btn-back--sm" href="index.php?ruta=admin_reportes">← Atrás</a>
</div>

<div class="page page-wide">
    <div class="cardbar">
        <div class="cardbar-left">
            <div class="brand-inline"><img class="logo-inline" src="assets/img/logo.png">
                <div>
                    <div class="brandname">ECOPUNTOS</div>
                    <div class="brandsub">SUMA PUNTOS, RESTA IMPACTO</div>
                </div>
            </div>
        </div>
        <div class="cardbar-center"><span class="link-top muted">Reporte: Recolecciones (Auditoría)</span></div>
        <div class="cardbar-right"><button onclick="window.print()" class="btn btn-outline">Imprimir</button></div>
    </div>
    <hr class="inner-divider">

    <form class="form-grid" method="get" action="index.php">
        <input type="hidden" name="ruta" value="reporte_recolecciones">
        <div>
            <label class="form-label">Empresa</label>
            <select name="empresa_id">
                <option value="">Todas</option>
                <?php
                $rsEmp = $mysqli->query("SELECT id,nombre FROM empresas ORDER BY nombre");
                while ($e = $rsEmp->fetch_assoc()):
                ?>
                    <option value="<?= (int)$e['id'] ?>" <?= $empresa_id == $e['id'] ? 'selected' : ''; ?>><?= htmlspecialchars($e['nombre']) ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        <div>
            <label class="form-label">Tipo</label>
            <select name="tipo_id">
                <option value="">Todos</option>
                <?php
                $rsT = $mysqli->query("SELECT id,nombre FROM residuo_tipos ORDER BY id");
                while ($t = $rsT->fetch_assoc()):
                ?>
                    <option value="<?= (int)$t['id'] ?>" <?= $tipo_id == $t['id'] ? 'selected' : ''; ?>><?= htmlspecialchars($t['nombre']) ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        <div>
            <label class="form-label">Estado</label>
            <select name="estado">
                <option value="">Todos</option>
                <?php foreach (['programada', 'en_ruta', 'completada', 'cancelada', 'no_realizada'] as $e): ?>
                    <option value="<?= $e ?>" <?= $estado === $e ? 'selected' : ''; ?>><?= ucfirst(str_replace('_', ' ', $e)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="form-label">Desde</label>
            <input type="date" name="f1" value="<?= htmlspecialchars($f1) ?>">
        </div>
        <div>
            <label class="form-label">Hasta</label>
            <input type="date" name="f2" value="<?= htmlspecialchars($f2) ?>">
        </div>
        <div class="form-full">
            <button class="btn btn-primary">Aplicar filtros</button>
        </div>
    </form>

    <div class="card">
        <div class="card-title">Totales</div>
        <div class="info-grid">
            <div><b>Recolecciones:</b> <?= number_format($total_recs) ?></div>
            <div><b>Peso (kg):</b> <?= number_format($total_kg, 2) ?></div>
            <div><b>Puntos:</b> <?= number_format($total_pts) ?></div>
        </div>
    </div>

    <div class="card">
        <div class="card-title">Detalle</div>
        <div style="overflow:auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Fecha</th>
                        <th>Hora</th>
                        <th>Modalidad</th>
                        <th>Usuario</th>
                        <th>Teléfono</th>
                        <th>WhatsApp</th>
                        <th>Empresa</th>
                        <th>Tipo</th>
                        <th>Peso</th>
                        <th>Puntos</th>
                        <th>Estado</th>
                        <th>Ciudad/Barrio</th>
                        <th>Dirección</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = 1;
                    foreach ($rows as $r): ?>
                        <tr>
                            <td><?= $i++ ?></td>
                            <td><?= htmlspecialchars($r['fecha_programada']) ?></td>
                            <td><?= htmlspecialchars($r['hora_turno']) ?></td>
                            <td><?= htmlspecialchars($r['modalidad']) ?></td>
                            <td><?= htmlspecialchars($r['usuario_nombre']) ?></td>
                            <td><?= htmlspecialchars($r['telefono']) ?></td>
                            <td><?= htmlspecialchars($r['whatsapp']) ?></td>
                            <td><?= htmlspecialchars($r['empresa_nombre']) ?></td>
                            <td><?= htmlspecialchars($r['tipo_nombre']) ?></td>
                            <td style="text-align:right"><?= number_format((float)$r['peso_kg'], 2) ?></td>
                            <td style="text-align:right"><?= (int)$r['puntos'] ?></td>
                            <td><?= htmlspecialchars($r['estado']) ?></td>
                            <td><?= htmlspecialchars($r['ciudad_txt'] . ' / ' . $r['barrio_txt']) ?></td>
                            <td><?= htmlspecialchars($r['direccion_servicio']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
    .table {
        width: 100%;
        border-collapse: collapse
    }

    .table th,
    .table td {
        border: 1px solid #cfd8cf;
        padding: 6px 8px;
        font-size: .95rem
    }

    @media print {

        .page-toolbar,
        .btn,
        .form-grid,
        .inner-divider {
            display: none
        }
    }
</style>