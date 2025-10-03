<?php
// --- Seguridad: solo admin
if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
    header('Location: index.php?ruta=login');
    exit;
}

function post($k, $d = '')
{
    return isset($_POST[$k]) ? trim($_POST[$k]) : $d;
}

/* =========================
   Acciones EMPRESA
   ========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'guardar_empresa') {
    $id     = (int) post('id', 0);
    $nombre = post('nombre');
    $ciudad = post('ciudad');
    $email  = post('email');
    $tel    = post('telefono');
    $activa = isset($_POST['activa']) ? 1 : 0;

    $t_org   = isset($_POST['tipo_org']) ? 1 : 0;
    $t_inorg = isset($_POST['tipo_inorg']) ? 1 : 0;
    $t_pel   = isset($_POST['tipo_pel']) ? 1 : 0;

    if ($id > 0) {
        $st = $mysqli->prepare("UPDATE empresas SET nombre=?, ciudad_base=?, email=?, telefono=?, activo=? WHERE id=?");
        $st->bind_param('ssssii', $nombre, $ciudad, $email, $tel, $activa, $id);
        $st->execute();
        $st->close();
        $mysqli->query("DELETE FROM empresa_tipos WHERE empresa_id={$id}");
        if ($t_org)   $mysqli->query("INSERT INTO empresa_tipos(empresa_id,tipo_id,por_semana,por_mes) VALUES($id,1,1,0)");
        if ($t_inorg) $mysqli->query("INSERT INTO empresa_tipos(empresa_id,tipo_id,por_semana,por_mes) VALUES($id,2,1,0)");
        if ($t_pel)   $mysqli->query("INSERT INTO empresa_tipos(empresa_id,tipo_id,por_semana,por_mes) VALUES($id,3,1,0)");
    } else {
        $st = $mysqli->prepare("INSERT INTO empresas(nombre,ciudad_base,email,telefono,activo) VALUES(?,?,?,?,?)");
        $st->bind_param('ssssi', $nombre, $ciudad, $email, $tel, $activa);
        $st->execute();
        $nuevoId = $st->insert_id;
        $st->close();
        if ($t_org)   $mysqli->query("INSERT INTO empresa_tipos(empresa_id,tipo_id,por_semana,por_mes) VALUES($nuevoId,1,1,0)");
        if ($t_inorg) $mysqli->query("INSERT INTO empresa_tipos(empresa_id,tipo_id,por_semana,por_mes) VALUES($nuevoId,2,1,0)");
        if ($t_pel)   $mysqli->query("INSERT INTO empresa_tipos(empresa_id,tipo_id,por_semana,por_mes) VALUES($nuevoId,3,1,0)");
    }
    header('Location: index.php?ruta=admin_empresas');
    exit;
}

if (isset($_GET['del_emp'])) {
    $id = (int) $_GET['del_emp'];
    $mysqli->query("DELETE FROM empresas WHERE id={$id}");
    header('Location: index.php?ruta=admin_empresas');
    exit;
}

/* =========================
   Acciones RECOLECTOR
   ========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'guardar_recolector') {
    $rid    = (int) post('rid', 0);
    $emp_id = (int) post('empresa_id');
    $nom    = post('r_nombre');
    $tdoc   = post('r_tdoc');
    $ndoc   = post('r_ndoc');
    $cel    = post('r_tel');
    $wsp    = post('r_wsp');
    $correo = post('r_correo');

    if ($rid > 0) {
        $st = $mysqli->prepare("UPDATE usuarios SET nombres=?, tdoc=?, ndoc=?, telefono=?, whatsapp=?, correo=?, empresa_id=?, rol='recolector' WHERE id=?");
        $st->bind_param('ssssssii', $nom, $tdoc, $ndoc, $cel, $wsp, $correo, $emp_id, $rid);
        $st->execute();
        $st->close();
    } else {
        $hash = password_hash('recolector123', PASSWORD_BCRYPT);
        $st = $mysqli->prepare("INSERT INTO usuarios(nombres,apellidos,tdoc,ndoc,telefono,whatsapp,correo,rol,empresa_id,contrasena,activo) VALUES(?, '', ?, ?, ?, ?, ?, 'recolector', ?, ?, 1)");
        $st->bind_param('ssssssiss', $nom, $tdoc, $ndoc, $cel, $wsp, $correo, $emp_id, $hash);
        $st->execute();
        $st->close();
    }
    header('Location: index.php?ruta=admin_empresas&empresa=' . $emp_id . '#rec');
    exit;
}

if (isset($_GET['del_rec'])) {
    $uid = (int) $_GET['del_rec'];
    $mysqli->query("UPDATE usuarios SET activo=0 WHERE id={$uid} AND rol='recolector'");
    header('Location: index.php?ruta=admin_empresas');
    exit;
}

/* =========================
   Datos para vista
   ========================= */
$empresas = $mysqli->query("
  SELECT e.*,
         GROUP_CONCAT(rt.nombre ORDER BY rt.id SEPARATOR ', ') AS tipos_txt
  FROM empresas e
  LEFT JOIN empresa_tipos et ON et.empresa_id=e.id
  LEFT JOIN residuo_tipos rt ON rt.id=et.tipo_id
  GROUP BY e.id
  ORDER BY e.id
");
$empSel = isset($_GET['empresa']) ? (int) $_GET['empresa'] : 0;

$tiposSel = ['1' => 0, '2' => 0, '3' => 0];
if ($empSel > 0) {
    $r = $mysqli->query("SELECT tipo_id FROM empresa_tipos WHERE empresa_id={$empSel}");
    while ($t = $r->fetch_assoc()) $tiposSel[(string)$t['tipo_id']] = 1;
}
$recolectores = $mysqli->query("
  SELECT id, nombres, tdoc, ndoc, telefono, whatsapp, correo, activo
  FROM usuarios
  WHERE rol='recolector' AND empresa_id " . ($empSel > 0 ? "={$empSel}" : "IS NOT NULL") . "
  ORDER BY activo DESC, nombres
");
$comboEmp = $mysqli->query("SELECT id, nombre FROM empresas ORDER BY id");
?>
<div class="page-toolbar">
    <a class="btn-back btn-back--sm" href="index.php?ruta=dashboard">← Atrás</a>
</div>

<div class="page page-wide">
    <div class="brand-inline">
        <img class="logo-inline" src="assets/img/logo.png" alt="">
        <div>
            <div class="brandname">ECOPUNTOS</div>
            <div class="brandsub">Empresas</div>
        </div>
    </div>

    <hr class="inner-divider">

    <!-- Form Empresa -->
    <form method="post" class="card">
        <div class="card-title">Crear / Editar Empresa</div>
        <input type="hidden" name="accion" value="guardar_empresa">
        <input type="hidden" name="id" id="emp_id" value="<?= $empSel ?>">

        <div class="form-grid">
            <div>
                <label class="form-label">Nombre</label>
                <input type="text" name="nombre" placeholder="Razón social">
            </div>
            <div>
                <label class="form-label">Ciudad base</label>
                <input type="text" name="ciudad" placeholder="Ciudad">
            </div>
            <div>
                <label class="form-label">Email</label>
                <input type="email" name="email" placeholder="contacto@empresa.com">
            </div>
            <div>
                <label class="form-label">Teléfono</label>
                <input type="text" name="telefono" placeholder="300...">
            </div>

            <div class="form-full">
                <label class="form-label">Tipos de residuo que atiende</label>
                <div class="chips">
                    <label class="chip"><input type="checkbox" name="tipo_org" <?= $tiposSel['1'] ? 'checked' : '' ?>><span>Orgánico</span></label>
                    <label class="chip"><input type="checkbox" name="tipo_inorg" <?= $tiposSel['2'] ? 'checked' : '' ?>><span>Inorgánico reciclable</span></label>
                    <label class="chip"><input type="checkbox" name="tipo_pel" <?= $tiposSel['3'] ? 'checked' : '' ?>><span>Peligroso</span></label>
                    <label class="chip chip--right"><input type="checkbox" name="activa" checked><span>Activa</span></label>
                </div>
            </div>
        </div>

        <div style="margin-top:10px">
            <button class="btn btn-primary">Guardar empresa</button>
        </div>
    </form>

    <!-- Listado Empresas -->
    <div class="card" style="margin-top:12px">
        <div class="card-title">Listado de empresas</div>
        <div style="overflow:auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nombre</th>
                        <th>Ciudad</th>
                        <th>Email</th>
                        <th>Teléfono</th>
                        <th>Tipos</th>
                        <th>Activa</th>
                        <th style="min-width:360px">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($e = $empresas->fetch_assoc()): ?>
                        <tr>
                            <td><?= (int)$e['id'] ?></td>
                            <td><?= htmlspecialchars($e['nombre']) ?></td>
                            <td><?= htmlspecialchars($e['ciudad_base']) ?></td>
                            <td><?= htmlspecialchars($e['email']) ?></td>
                            <td><?= htmlspecialchars($e['telefono']) ?></td>
                            <td><?= htmlspecialchars($e['tipos_txt'] ?: '-') ?></td>
                            <td><?= ((int)$e['activo'] ? 'Sí' : 'No') ?></td>
                            <td class="nowrap">
                                <a class="btn btn-outline" href="index.php?ruta=admin_empresas&empresa=<?= (int)$e['id'] ?>">Editar</a>
                                <a class="btn btn-outline" href="index.php?ruta=admin_empresas&del_emp=<?= (int)$e['id'] ?>" onclick="return confirm('Eliminar empresa?')">Eliminar</a>
                                <a class="btn btn-outline" href="index.php?ruta=admin_empresas&empresa=<?= (int)$e['id'] ?>#rec">Recolectores</a>
                                <!-- Reportes por empresa -->
                                <a class="btn btn-outline" href="index.php?ruta=reporte_empresa&empresa=<?= (int)$e['id'] ?>&sec=recolectores">📄 Recolectores</a>
                                <a class="btn btn-outline" href="index.php?ruta=reporte_empresa&empresa=<?= (int)$e['id'] ?>&sec=recolecciones">📑 Recolecciones</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Recolectores -->
    <a id="rec"></a>
    <div class="card rec-card">
        <div class="card-title">
            Recolectores — Empresa:
            <b>
                <?php
                if ($empSel) {
                    $nom = $mysqli->query("SELECT nombre FROM empresas WHERE id={$empSel}")->fetch_row()[0] ?? '-';
                    echo htmlspecialchars($nom);
                } else echo 'Seleccione una empresa';
                ?>
            </b>
        </div>

        <div class="rec-grid">
            <form method="post" class="rec-form">
                <input type="hidden" name="accion" value="guardar_recolector">
                <input type="hidden" name="rid" value="0">

                <div>
                    <label class="form-label">Empresa</label>
                    <select name="empresa_id" required>
                        <?php $comboEmp->data_seek(0);
                        while ($c = $comboEmp->fetch_assoc()): ?>
                            <option value="<?= (int)$c['id'] ?>" <?= $empSel == $c['id'] ? 'selected' : '' ?>>
                                <?= (int)$c['id'] . ' — ' . htmlspecialchars($c['nombre']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div><label class="form-label">Nombre</label><input type="text" name="r_nombre" required></div>
                <div>
                    <label class="form-label">Tipo Doc</label>
                    <select name="r_tdoc">
                        <option value="CC">CC</option>
                        <option value="CE">CE</option>
                        <option value="NIT">NIT</option>
                    </select>
                </div>
                <div><label class="form-label">N° Doc</label><input type="text" name="r_ndoc"></div>
                <div><label class="form-label">Teléfono</label><input type="text" name="r_tel"></div>
                <div><label class="form-label">WhatsApp</label><input type="text" name="r_wsp"></div>
                <div class="form-full"><label class="form-label">Correo</label><input type="email" name="r_correo"></div>
                <div class="form-full" style="margin-top:6px"><button class="btn btn-primary">Guardar recolector</button></div>
            </form>

            <div class="rec-table">
                <div style="overflow:auto">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Nombre</th>
                                <th>Doc</th>
                                <th>Tel</th>
                                <th>WhatsApp</th>
                                <th>Correo</th>
                                <th>Activo</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($r = $recolectores->fetch_assoc()): ?>
                                <tr>
                                    <td><?= (int)$r['id'] ?></td>
                                    <td><?= htmlspecialchars($r['nombres']) ?></td>
                                    <td><?= htmlspecialchars(($r['tdoc'] ?? '') . ' ' . ($r['ndoc'] ?? '')) ?></td>
                                    <td><?= htmlspecialchars($r['telefono'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($r['whatsapp'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($r['correo'] ?? '') ?></td>
                                    <td><?= ((int)$r['activo'] ? 'Sí' : 'No') ?></td>
                                    <td class="nowrap">
                                        <a class="btn btn-outline" href="index.php?ruta=admin_empresas&del_rec=<?= (int)$r['id'] ?>" onclick="return confirm('Desactivar recolector?')">Desactivar</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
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

    .nowrap {
        white-space: nowrap
    }

    .chips {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        align-items: center
    }

    .chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 10px;
        border: 1px solid #cfd8cf;
        border-radius: 999px;
        background: #fff
    }

    .chip input {
        transform: translateY(1px)
    }

    .chip--right {
        margin-left: auto
    }

    .rec-card {
        margin-top: 12px
    }

    .rec-grid {
        display: grid;
        grid-template-columns: 380px 1fr;
        gap: 16px
    }

    @media (max-width:860px) {
        .rec-grid {
            grid-template-columns: 1fr
        }
    }

    .rec-form {
        display: grid;
        gap: 10px;
        grid-template-columns: 1fr 1fr
    }

    .rec-form .form-full {
        grid-column: 1/-1
    }
</style>