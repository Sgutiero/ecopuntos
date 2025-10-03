<?php
// publico/vistas/reporte_pqrs_auditoria.php
if (!isset($_SESSION['usuario'])) {
    header('Location: index.php?ruta=login');
    exit;
}
require_once __DIR__ . '/../includes/config.php';

$estado = $_GET['estado'] ?? '';
$tipo   = $_GET['tipo'] ?? '';
$f1     = $_GET['f1'] ?? '';
$f2     = $_GET['f2'] ?? '';

$cond = [];
if ($estado !== '') $cond[] = "estado='" . $mysqli->real_escape_string($estado) . "'";
if ($tipo !== '')   $cond[] = "tipo='" . $mysqli->real_escape_string($tipo) . "'";
if ($f1 !== '' && $f2 !== '') $cond[] = "fecha BETWEEN '" . $mysqli->real_escape_string($f1) . "' AND '" . $mysqli->real_escape_string($f2) . "'";
$where = $cond ? ('WHERE ' . implode(' AND ', $cond)) : '';

$sql = "SELECT * FROM vw_pqrs_auditoria $where ORDER BY fecha DESC, id DESC";
$rows = $mysqli->query($sql)->fetch_all(MYSQLI_ASSOC);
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
                    <div class="brandsub">Reporte PQRS (Auditoría)</div>
                </div>
            </div>
        </div>
        <div class="cardbar-right"><button onclick="window.print()" class="btn btn-outline">Imprimir</button></div>
    </div>
    <hr class="inner-divider">

    <form class="form-grid" method="get" action="index.php">
        <input type="hidden" name="ruta" value="reporte_pqrs_auditoria">
        <div>
            <label class="form-label">Estado</label>
            <select name="estado">
                <option value="">Todos</option>
                <?php foreach (['pendiente', 'resuelto', 'cerrado'] as $es): ?>
                    <option value="<?= $es ?>" <?= $estado === $es ? 'selected' : ''; ?>><?= ucfirst($es) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="form-label">Tipo</label>
            <select name="tipo">
                <option value="">Todos</option>
                <?php foreach (['Peticion', 'Queja', 'Reclamo', 'Sugerencia'] as $t): ?>
                    <option value="<?= $t ?>" <?= $tipo === $t ? 'selected' : ''; ?>><?= $t ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div><label class="form-label">Desde</label><input type="date" name="f1" value="<?= htmlspecialchars($f1) ?>"></div>
        <div><label class="form-label">Hasta</label><input type="date" name="f2" value="<?= htmlspecialchars($f2) ?>"></div>
        <div class="form-full"><button class="btn btn-primary">Aplicar filtros</button></div>
    </form>

    <div class="card">
        <div class="card-title">Detalle</div>
        <div style="overflow:auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Fecha</th>
                        <th>Usuario</th>
                        <th>Contacto</th>
                        <th>Tipo</th>
                        <th>Estado</th>
                        <th>Mensaje</th>
                        <th>Respuesta</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = 1;
                    foreach ($rows as $r): ?>
                        <tr>
                            <td><?= $i++ ?></td>
                            <td><?= htmlspecialchars($r['fecha']) ?></td>
                            <td><?= htmlspecialchars($r['usuario']) ?></td>
                            <td>
                                <?= htmlspecialchars($r['correo']) ?><br>
                                Tel: <?= htmlspecialchars($r['telefono']) ?> / WApp: <?= htmlspecialchars($r['whatsapp']) ?>
                            </td>
                            <td><?= htmlspecialchars($r['tipo']) ?></td>
                            <td><?= htmlspecialchars($r['estado']) ?></td>
                            <td style="max-width:380px"><?= nl2br(htmlspecialchars($r['mensaje'])) ?></td>
                            <td style="max-width:380px"><?= nl2br(htmlspecialchars($r['respuesta'])) ?></td>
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
        vertical-align: top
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