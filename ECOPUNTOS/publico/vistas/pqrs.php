<?php
if (!isset($_SESSION['usuario'])) {
    header('Location: index.php?ruta=login');
    exit;
}

$usuario = $_SESSION['usuario'];
$usuario_id = (int)($usuario['id'] ?? 0);
$nombre = $usuario['nombre'] ?? '';
?>
<div class="page-toolbar">
    <a class="btn-back btn-back--sm" href="index.php?ruta=dashboard">← Atrás</a>
</div>

<div class="page page-narrow">
    <div class="cardbar">
        <div class="cardbar-left">
            <div class="brand-inline">
                <img src="assets/img/logo.png" class="logo-inline" alt="ECOPUNTOS">
                <div>
                    <div class="brandname">ECOPUNTOS</div>
                    <div class="brandsub">SUMA PUNTOS, RESTA IMPACTO</div>
                </div>
            </div>
        </div>
        <div class="cardbar-center">
            <span class="link-top muted">PQRS</span>
        </div>
        <div class="cardbar-right">
            <a class="link-top" href="index.php?ruta=perfil">Mi Perfil</a>
        </div>
    </div>

    <hr class="inner-divider">

    <h1 class="dash-title">PQRS</h1>
    <p class="dash-sub">Hola <?= htmlspecialchars($nombre) ?>, envíanos tus quejas, peticiones o sugerencias:</p>

    <?php if (!empty($_SESSION['flash'])): ?>
        <div class="card" style="background:#f6fff6;border-color:#cfe8cf">
            <?= htmlspecialchars($_SESSION['flash']) ?>
        </div>
        <?php unset($_SESSION['flash']); ?>
    <?php endif; ?>

    <form action="index.php?ruta=guardar_pqrs" method="POST" class="prog-form">
        <input type="hidden" name="usuario_id" value="<?= $usuario_id ?>">
        <div class="form-col-full">
            <label class="form-label" for="tipo">Tipo de solicitud</label>
            <select id="tipo" name="tipo" required>
                <option value="">Selecciona</option>
                <option value="peticion">Petición</option>
                <option value="queja">Queja</option>
                <option value="reclamo">Reclamo</option>
                <option value="sugerencia">Sugerencia</option>
            </select>
        </div>

        <div class="form-col-full">
            <label class="form-label" for="mensaje">Mensaje</label>
            <textarea id="mensaje" name="mensaje" rows="5" placeholder="Escribe tu mensaje..." required></textarea>
        </div>

        <div class="form-col-full">
            <button type="submit" class="btn btn-primary btn-block">Enviar</button>
        </div>
    </form>

    <div class="card">
        <div class="card-title">Tus últimas solicitudes</div>
        <div class="hist-grid" style="grid-template-columns:150px 130px 1fr 140px;">
            <div class="row-date" style="font-weight:700">Fecha</div>
            <div class="row-type" style="font-weight:700">Tipo</div>
            <div style="font-weight:700">Mensaje</div>
            <div class="row-pts" style="font-weight:700">Estado</div>

            <?php
            try {
                $stmt = $mysqli->prepare("SELECT fecha, tipo, mensaje, estado 
                                          FROM pqrs 
                                          WHERE usuario_id=? 
                                          ORDER BY fecha DESC 
                                          LIMIT 10");
                $stmt->bind_param('i', $usuario_id);
                $stmt->execute();
                $rs = $stmt->get_result();
                if ($rs->num_rows === 0): ?>
                    <div class="grid-full empty">Aún no tienes solicitudes.</div>
                    <?php else:
                    while ($row = $rs->fetch_assoc()):
                    ?>
                        <div class="row-date"><?= htmlspecialchars($row['fecha']) ?></div>
                        <div class="row-type"><?= htmlspecialchars(ucfirst($row['tipo'])) ?></div>
                        <div><?= nl2br(htmlspecialchars($row['mensaje'])) ?></div>
                        <div class="row-pts"><?= htmlspecialchars(ucfirst($row['estado'])) ?></div>
            <?php
                    endwhile;
                endif;
                $stmt->close();
            } catch (Throwable $e) {
                echo '<div class="grid-full empty">No se pudo leer el historial (¿tabla <code>pqrs</code> creada?).</div>';
            }
            ?>
        </div>
    </div>
</div>