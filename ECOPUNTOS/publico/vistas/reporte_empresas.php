<?php
// publico/vistas/reporte_empresa.php
if (!isset($_SESSION['usuario'])) {
    header('Location: index.php?ruta=login');
    exit;
}
require_once __DIR__ . '/../includes/config.php';

$empresa = isset($_GET['empresa']) ? (int)$_GET['empresa'] : 0;
$sec     = isset($_GET['sec']) ? $_GET['sec'] : 'recolectores'; // recolectores|recolecciones
if ($empresa <= 0) {
    echo "<div class='page'><b>Empresa no válida.</b></div>";
    return;
}

// ficha empresa
$e = $mysqli->query("SELECT * FROM empresas WHERE id=$empresa")->fetch_assoc();
if (!$e) {
    echo "<div class='page'><b>Empresa no existe.</b></div>";
    return;
}
?>
<div class="page-toolbar">
    <a class="btn-back btn-back--sm" href="index.php?ruta=admin_empresas">← Atrás</a>
</div>

<div class="page page-wide">
    <div class="cardbar">
        <div class="cardbar-left">
            <div class="brand-inline"><img class="logo-inline" src="assets/img/logo.png">
                <div>
                    <div class="brandname"><?= htmlspecialchars($e['nombre']) ?></div>
                    <div class="brandsub">Reportes de Empresa</div>
                </div>
            </div>
        </div>
        <div class="cardbar-center">
            <a class="link-top <?= $sec === 'recolectores' ? 'muted' : '' ?>" href="index.php?ruta=reporte_empresa&empresa=<?= $empresa ?>&sec=recolectores">Recolectores</a>
            &nbsp;|&nbsp;
            <a class="link-top <?= $sec === 'recolecciones' ? 'muted' : '' ?>" href="index.php?ruta=reporte_empresa&empresa=<?= $empresa ?>&sec=recolecciones">Recolecciones</a>
        </div>
        <div class="cardbar-right"><button onclick="window.print()" class="btn btn-outline">Imprimir</button></div>
    </div>
    <hr class="inner-divider">

    <div class="card">
        <div class="info-grid">
            <div><b>Ciudad base:</b> <?= htmlspecialchars($e['ciudad_base']) ?></div>
            <div><b>Email:</b> <?= htmlspecialchars($e['email']) ?></div>
            <div><b>Teléfono:</b> <?= htmlspecialchars($e['telefono']) ?></div>
        </div>
    </div>

    <?php if ($sec === 'recolectores'):
        $rs = $mysqli->query("SELECT * FROM vw_recolectores_por_empresa WHERE empresa_id=$empresa ORDER BY recolector");
        $rows = $rs->fetch_all(MYSQLI_ASSOC);
    ?>
        <div class="card">
            <div class="card-title">Recolectores (<?= count($rows) ?>)</div>
            <div style="overflow:auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Nombre</th>
                            <th>Documento</th>
                            <th>Correo</th>
                            <th>Teléfono</th>
                            <th>WhatsApp</th>
                            <th>Ciudad/Barrio</th>
                            <th>Dirección</th>
                            <th>Activo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $i = 1;
                        foreach ($rows as $r): ?>
                            <tr>
                                <td><?= $i++ ?></td>
                                <td><?= htmlspecialchars($r['recolector']) ?></td>
                                <td><?= htmlspecialchars($r['tdoc'] . ' ' . $r['ndoc']) ?></td>
                                <td><?= htmlspecialchars($r['correo']) ?></td>
                                <td><?= htmlspecialchars($r['telefono']) ?></td>
                                <td><?= htmlspecialchars($r['whatsapp']) ?></td>
                                <td><?= htmlspecialchars($r['ciudad'] . ' / ' . $r['barrio']) ?></td>
                                <td><?= htmlspecialchars($r['direccion']) ?></td>
                                <td><?= $r['activo'] ? 'Sí' : 'No' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php else:
        // filtros recolecciones por empresa
        $f1 = $_GET['f1'] ?? '';
        $f2 = $_GET['f2'] ?? '';
        $tipo = (int)($_GET['tipo_id'] ?? 0);
        $estado = $_GET['estado'] ?? '';
        $cond = ["empresa_id=$empresa"];
        $params = [];
        if ($tipo > 0)   $cond[] = "tipo_nombre IN (SELECT nombre FROM residuo_tipos WHERE id=$tipo)";
        if ($estado !== '') $cond[] = "estado='" . $mysqli->real_escape_string($estado) . "'";
        if ($f1 !== '' && $f2 !== '') $cond[] = "fecha_programada BETWEEN '" . $mysqli->real_escape_string($f1) . "' AND '" . $mysqli->real_escape_string($f2) . "'";
        $where = 'WHERE ' . implode(' AND ', $cond);

        $sql = "SELECT * FROM vw_recolecciones_auditoria $where ORDER BY fecha_programada DESC, id DESC";
        $rows = $mysqli->query($sql)->fetch_all(MYSQLI_ASSOC);
        $tot_kg = 0;
        $tot_pts = 0;
        foreach ($rows as $r) {
            $tot_kg += (float)$r['peso_kg'];
            $tot_pts += (int)$r['puntos'];
        }
    ?>
        <form class="form-grid" method="get" action="index.php">
            <input type="hidden" name="ruta" value="reporte_empresa">
            <input type="hidden" name="empresa" value="<?= $empresa ?>">
            <input type="hidden" name="sec" value="recolecciones">
            <div>
                <label class="form-label">Tipo</label>
                <select name="tipo_id">
                    <option value="">Todos</option>
                    <?php $rsT = $mysqli->query("SELECT id,nombre FROM residuo_tipos");
                    while ($t = $rsT->fetch_assoc()): ?>
                        <option value="<?= (int)$t['id'] ?>" <?= $tipo == $t['id'] ? 'selected' : ''; ?>><?= htmlspecialchars($t['nombre']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div>
                <label class="form-label">Estado</label>
                <select name="estado">
                    <option value="">Todos</option>
                    <?php foreach (['programada', 'en_ruta', 'completada', 'cancelada', 'no_realizada'] as $es): ?>
                        <option value="<?= $es ?>" <?= $estado === $es ? 'selected' : ''; ?>><?= ucfirst(str_replace('_', ' ', $es)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div><label class="form-label">Desde</label><input type="date" name="f1" value="<?= htmlspecialchars($f1) ?>"></div>
            <div><label class="form-label">Hasta</label><input type="date" name="f2" value="<?= htmlspecialchars($f2) ?>"></div>
            <div class="form-full"><button class="btn btn-primary">Aplicar filtros</button></div>
        </form>

        <div class="card">
            <div class="card-title">Recolecciones (<?= count($rows) ?>)</div>
            <div class="info-grid">
                <div><b>Peso (kg):</b> <?= number_format($tot_kg, 2) ?></div>
                <div><b>Puntos:</b> <?= number_format($tot_pts) ?></div>
            </div>
            <div style="overflow:auto; margin-top:8px">
                <table class="table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Fecha</th>
                            <th>Hora</th>
                            <th>Usuario</th>
                            <th>Teléfono</th>
                            <th>WhatsApp</th>
                            <th>Tipo</th>
                            <th>Peso</th>
                            <th>Puntos</th>
                            <th>Estado</th>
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
                                <td><?= htmlspecialchars($r['usuario_nombre']) ?></td>
                                <td><?= htmlspecialchars($r['telefono']) ?></td>
                                <td><?= htmlspecialchars($r['whatsapp']) ?></td>
                                <td><?= htmlspecialchars($r['tipo_nombre']) ?></td>
                                <td style="text-align:right"><?= number_format((float)$r['peso_kg'], 2) ?></td>
                                <td style="text-align:right"><?= (int)$r['puntos'] ?></td>
                                <td><?= htmlspecialchars($r['estado']) ?></td>
                                <td><?= htmlspecialchars($r['ciudad_txt'] . '/' . $r['barrio_txt'] . ' - ' . $r['direccion_servicio']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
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