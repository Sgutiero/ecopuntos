<?php
if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
    header('Location: index.php?ruta=login');
    exit;
}

$locSel = (int)($_GET['localidad_id'] ?? 0);
$d1     = $_GET['d1'] ?? date('Y-m-01');
$d2     = $_GET['d2'] ?? date('Y-m-d');

$locs = $mysqli->query("SELECT id, CONCAT(ciudad,' - ',nombre) AS nom FROM localidades ORDER BY ciudad,nombre");

$sql = "
  SELECT rt.nombre AS tipo, SUM(COALESCE(r.peso_kg,0)) AS kg, COUNT(*) AS n
  FROM recolecciones r
  JOIN residuo_tipos rt ON rt.id=r.tipo_id
  WHERE r.fecha_programada BETWEEN ? AND ?
";
$params = [$d1, $d2];
$types = 'ss';
if ($locSel > 0) {
    $sql .= " AND r.localidad_id=? ";
    $params[] = $locSel;
    $types .= 'i';
}
$sql .= " GROUP BY rt.id ORDER BY rt.id";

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
        <div class="cardbar-center"><span class="link-top muted">Totales por Tipo de Residuo</span></div>
        <div class="cardbar-right"><button onclick="window.print()" class="btn btn-primary">Imprimir</button></div>
    </div>
    <hr class="inner-divider">

    <div class="card">
        <div class="card-title">Filtros</div>
        <form method="get" class="form-grid">
            <input type="hidden" name="ruta" value="reporte_totales">
            <div>
                <div class="form-label">Desde</div><input type="date" name="d1" value="<?= htmlspecialchars($d1) ?>">
            </div>
            <div>
                <div class="form-label">Hasta</div><input type="date" name="d2" value="<?= htmlspecialchars($d2) ?>">
            </div>
            <div class="form-full">
                <div class="form-label">Localidad</div>
                <select name="localidad_id">
                    <option value="0">— Todas —</option>
                    <?php while ($l = $locs->fetch_assoc()): ?>
                        <option value="<?= (int)$l['id'] ?>" <?= $locSel == (int)$l['id'] ? 'selected' : '' ?>><?= htmlspecialchars($l['nom']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-full"><button class="btn btn-primary">Aplicar</button></div>
        </form>
    </div>

    <div class="card">
        <div class="card-title">Resultados</div>
        <div style="overflow:auto">
            <table style="width:100%; border-collapse:collapse">
                <thead>
                    <tr style="border-bottom:1px solid #cfd8cf; text-align:left">
                        <th style="padding:6px">Tipo</th>
                        <th style="padding:6px">Kg</th>
                        <th style="padding:6px"># Recolecciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $tkg = 0;
                    $tn = 0;
                    while ($r = $rs->fetch_assoc()): $tkg += (float)$r['kg'];
                        $tn += (int)$r['n']; ?>
                        <tr style="border-top:1px solid #eee">
                            <td style="padding:6px"><?= htmlspecialchars($r['tipo']) ?></td>
                            <td style="padding:6px"><?= number_format((float)$r['kg'], 2) ?></td>
                            <td style="padding:6px"><?= (int)$r['n'] ?></td>
                        </tr>
                    <?php endwhile; ?>
                    <tr style="border-top:2px solid #cfd8cf; font-weight:700">
                        <td style="padding:6px">Totales</td>
                        <td style="padding:6px"><?= number_format($tkg, 2) ?></td>
                        <td style="padding:6px"><?= (int)$tn ?></td>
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