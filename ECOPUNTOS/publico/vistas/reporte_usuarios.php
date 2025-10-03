<?php
if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
    header('Location: index.php?ruta=login');
    exit;
}

$uSel = (int)($_GET['usuario_id'] ?? 0);
$d1   = $_GET['d1'] ?? date('Y-m-01');
$d2   = $_GET['d2'] ?? date('Y-m-d');

$usuarios = $mysqli->query("SELECT id, CONCAT(nombres,' ',apellidos) AS nom FROM usuarios ORDER BY nom");

$sql = "
  SELECT r.id, r.fecha_programada AS fecha, r.peso_kg, r.puntos,
         e.nombre AS empresa, rt.nombre AS tipo, rs.nombre AS subtipo
  FROM recolecciones r
  JOIN empresas e ON e.id=r.empresa_id
  JOIN residuo_tipos rt ON rt.id=r.tipo_id
  LEFT JOIN residuo_subtipos rs ON rs.id=r.subtipo_id
  WHERE r.fecha_programada BETWEEN ? AND ?
";
$params = [$d1, $d2];
$types  = 'ss';
if ($uSel > 0) {
    $sql .= " AND r.usuario_id=? ";
    $params[] = $uSel;
    $types   .= 'i';
}
$sql .= " ORDER BY r.fecha_programada DESC, r.id DESC";

$st = $mysqli->prepare($sql);
$st->bind_param($types, ...$params);
$st->execute();
$rs = $st->get_result();
?>
<div class="page-toolbar"><a class="btn-back btn-back--sm" href="index.php?ruta=admin_reportes">← Atrás</a></div>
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
        <div class="cardbar-center"><span class="link-top muted">Reporte por Usuario</span></div>
        <div class="cardbar-right"><button onclick="window.print()" class="btn btn-primary">Imprimir</button></div>
    </div>
    <hr class="inner-divider">

    <div class="card">
        <div class="card-title">Filtros</div>
        <form method="get" class="form-grid">
            <input type="hidden" name="ruta" value="reporte_usuarios">
            <div>
                <div class="form-label">Desde</div>
                <input type="date" name="d1" value="<?= htmlspecialchars($d1) ?>">
            </div>
            <div>
                <div class="form-label">Hasta</div>
                <input type="date" name="d2" value="<?= htmlspecialchars($d2) ?>">
            </div>
            <div class="form-full">
                <div class="form-label">Usuario</div>
                <select name="usuario_id">
                    <option value="0">— Todos —</option>
                    <?php while ($u = $usuarios->fetch_assoc()): ?>
                        <option value="<?= (int)$u['id'] ?>" <?= $uSel == (int)$u['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($u['nom']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-full">
                <button class="btn btn-primary">Aplicar</button>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-title">Resultados</div>
        <div style="overflow:auto">
            <table style="width:100%; border-collapse:collapse">
                <thead>
                    <tr style="border-bottom:1px solid #cfd8cf; text-align:left">
                        <th style="padding:6px">Fecha</th>
                        <th style="padding:6px">Empresa</th>
                        <th style="padding:6px">Tipo</th>
                        <th style="padding:6px">Peso (kg)</th>
                        <th style="padding:6px">Puntos</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $tkg = 0;
                    $tpts = 0;
                    while ($r = $rs->fetch_assoc()): $tkg += (float)$r['peso_kg'];
                        $tpts += (int)$r['puntos']; ?>
                        <tr style="border-top:1px solid #eee">
                            <td style="padding:6px"><?= htmlspecialchars($r['fecha']) ?></td>
                            <td style="padding:6px"><?= htmlspecialchars($r['empresa']) ?></td>
                            <td style="padding:6px"><?= htmlspecialchars($r['tipo'] . ($r['subtipo'] ? ' / ' . $r['subtipo'] : '')) ?></td>
                            <td style="padding:6px"><?= number_format((float)$r['peso_kg'], 2) ?></td>
                            <td style="padding:6px"><?= (int)$r['puntos'] ?></td>
                        </tr>
                    <?php endwhile; ?>
                    <tr style="border-top:2px solid #cfd8cf; font-weight:700">
                        <td style="padding:6px" colspan="3">Totales</td>
                        <td style="padding:6px"><?= number_format($tkg, 2) ?></td>
                        <td style="padding:6px"><?= (int)$tpts ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
<style>
    @media print {

        .page-toolbar,
        .btn,
        .cardbar-right {
            display: none !important
        }

        .page {
            border: 0;
            box-shadow: none
        }
    }
</style>