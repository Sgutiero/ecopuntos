<?php
if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
    header('Location: index.php?ruta=login');
    exit;
}
$rs = $mysqli->query("
  SELECT p.id, p.fecha, p.tipo, p.mensaje, u.nombres, u.apellidos
  FROM pqrs p JOIN usuarios u ON u.id=p.usuario_id
  WHERE p.estado='pendiente' ORDER BY p.fecha DESC, p.id DESC
");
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
        <div class="cardbar-center"><span class="link-top muted">Reporte: PQRS Pendientes</span></div>
        <div class="cardbar-right"><button onclick="window.print()" class="btn btn-primary">Imprimir</button></div>
    </div>
    <hr class="inner-divider">
    <div class="card">
        <div class="card-title">Pendientes</div>
        <div style="overflow:auto">
            <table style="width:100%; border-collapse:collapse">
                <thead>
                    <tr style="text-align:left; border-bottom:1px solid #cfd8cf">
                        <th style="padding:6px">#</th>
                        <th style="padding:6px">Fecha</th>
                        <th style="padding:6px">Usuario</th>
                        <th style="padding:6px">Tipo</th>
                        <th style="padding:6px">Mensaje</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($r = $rs->fetch_assoc()): ?>
                        <tr style="border-top:1px solid #eee">
                            <td style="padding:6px"><?= (int)$r['id'] ?></td>
                            <td style="padding:6px"><?= htmlspecialchars($r['fecha']) ?></td>
                            <td style="padding:6px"><?= htmlspecialchars(trim(($r['nombres'] ?? '') . ' ' . ($r['apellidos'] ?? ''))) ?></td>
                            <td style="padding:6px"><?= htmlspecialchars(ucfirst($r['tipo'])) ?></td>
                            <td style="padding:6px"><?= nl2br(htmlspecialchars($r['mensaje'])) ?></td>
                        </tr>
                    <?php endwhile; ?>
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