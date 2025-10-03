<?php
// publico/vistas/reporte_pqrs.php
require_once __DIR__ . '/../includes/config.php';
if (!isset($_SESSION['usuario'])) {
    header('Location:index.php?ruta=login');
    exit;
}

$id = isset($_GET['id']) && ctype_digit($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) {
    header('Location:index.php?ruta=admin_pqrs');
    exit;
}

$sql = "SELECT p.*, u.nombres,u.apellidos,u.correo,u.telefono,u.whatsapp,u.ciudad,u.barrio,u.direccion
        FROM pqrs p
        JOIN usuarios u ON u.id=p.usuario_id
        WHERE p.id=?";
$st = $mysqli->prepare($sql);
$st->bind_param('i', $id);
$st->execute();
$p = $st->get_result()->fetch_assoc();
if (!$p) {
    header('Location:index.php?ruta=admin_pqrs');
    exit;
}
?>
<style>
    @media print {
        .noprint {
            display: none
        }

        .page {
            border: none;
            box-shadow: none
        }
    }
</style>
<div class="page page-wide">
    <div class="cardbar">
        <div class="cardbar-left">
            <div class="brand-inline">
                <img class="logo-inline" src="assets/img/logo.png" alt="">
                <div>
                    <div class="brandname">ECOPUNTOS</div>
                    <div class="brandsub">REPORTE PQRS</div>
                </div>
            </div>
        </div>
        <div class="cardbar-right noprint">
            <a class="btn btn-outline" href="index.php?ruta=admin_pqrs&estado=<?= htmlspecialchars($p['estado']) ?>">← Volver</a>
            <button class="btn btn-primary" onclick="window.print()">Imprimir</button>
        </div>
    </div>
    <hr class="inner-divider">

    <div class="card">
        <div class="card-title">Caso #<?= $p['id'] ?> — <?= htmlspecialchars(strtoupper($p['estado'])) ?></div>
        <table style="width:100%; border-collapse:collapse">
            <tr>
                <td style="padding:6px;width:220px"><b>Fecha creación</b></td>
                <td style="padding:6px"><?= htmlspecialchars($p['creado_en']) ?></td>
            </tr>
            <tr>
                <td style="padding:6px"><b>Tipo</b></td>
                <td style="padding:6px"><?= htmlspecialchars($p['tipo']) ?></td>
            </tr>
            <tr>
                <td style="padding:6px"><b>Asunto</b></td>
                <td style="padding:6px"><?= htmlspecialchars($p['asunto']) ?></td>
            </tr>
            <tr>
                <td style="padding:6px"><b>Mensaje</b></td>
                <td style="padding:6px;white-space:pre-wrap"><?= htmlspecialchars($p['mensaje']) ?></td>
            </tr>
            <tr>
                <td style="padding:6px"><b>Respuesta</b></td>
                <td style="padding:6px;white-space:pre-wrap"><?= htmlspecialchars($p['respuesta'] ?: '—') ?></td>
            </tr>
            <tr>
                <td style="padding:6px"><b>Resuelto en</b></td>
                <td style="padding:6px"><?= htmlspecialchars($p['resuelto_en'] ?: '—') ?></td>
            </tr>
        </table>
    </div>

    <div class="card">
        <div class="card-title">Datos del usuario</div>
        <table style="width:100%; border-collapse:collapse">
            <tr>
                <td style="padding:6px;width:220px"><b>Nombre</b></td>
                <td style="padding:6px"><?= htmlspecialchars($p['nombres'] . ' ' . $p['apellidos']) ?></td>
            </tr>
            <tr>
                <td style="padding:6px"><b>Correo</b></td>
                <td style="padding:6px"><?= htmlspecialchars($p['correo'] ?: '—') ?></td>
            </tr>
            <tr>
                <td style="padding:6px"><b>Teléfono / WhatsApp</b></td>
                <td style="padding:6px"><?= htmlspecialchars($p['telefono'] ?: '—') ?> / <?= htmlspecialchars($p['whatsapp'] ?: '—') ?></td>
            </tr>
            <tr>
                <td style="padding:6px"><b>Ciudad / Barrio</b></td>
                <td style="padding:6px"><?= htmlspecialchars(($p['ciudad'] ?: '—') . ' / ' . ($p['barrio'] ?: '—')) ?></td>
            </tr>
            <tr>
                <td style="padding:6px"><b>Dirección</b></td>
                <td style="padding:6px"><?= htmlspecialchars($p['direccion'] ?: '—') ?></td>
            </tr>
        </table>
    </div>
</div>