<?php
// ---- Acceso sólo ADMIN
if (!isset($_SESSION['usuario']) || (($_SESSION['usuario']['rol'] ?? '') !== 'admin')) {
    header('Location: index.php?ruta=login');
    exit;
}

// Para mensajes simples
$msg = '';
$err = '';

// Empresas para el <select>
$empresas_rs = $mysqli->query("SELECT id, nombre FROM empresas ORDER BY id");
$EMPRESAS = [];
while ($row = $empresas_rs->fetch_assoc()) $EMPRESAS[(int)$row['id']] = $row['nombre'];

// === Acciones CRUD ===
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    // Crear
    if ($accion === 'crear') {
        try {
            $activo = isset($_POST['activo']) ? 1 : 0;
            $rol = $_POST['rol'] ?? 'cliente';
            $empresa_id = null;
            if (in_array($rol, ['empresa', 'recolector'], true)) {
                $empresa_id = ($_POST['empresa_id'] ?? '') !== '' ? (int)$_POST['empresa_id'] : null;
            }

            // contraseña requerida al crear
            if (empty($_POST['contrasena'])) {
                throw new Exception('La contraseña es obligatoria al crear el usuario.');
            }
            $hash = password_hash($_POST['contrasena'], PASSWORD_BCRYPT);

            $st = $mysqli->prepare("INSERT INTO usuarios
            (nombres, apellidos, tdoc, ndoc, correo, pais, ciudad, barrio, direccion, telefono, whatsapp, rol, empresa_id, contrasena, activo)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $st->bind_param(
                'ssssssssssssisi',
                $_POST['nombres'],
                $_POST['apellidos'],
                $_POST['tdoc'],
                $_POST['ndoc'],
                $_POST['correo'],
                $_POST['pais'],
                $_POST['ciudad'],
                $_POST['barrio'],
                $_POST['direccion'],
                $_POST['telefono'],
                $_POST['whatsapp'],
                $rol,
                $empresa_id,
                $hash,
                $activo
            );
            $st->execute();
            $st->close();
            $msg = 'Usuario creado correctamente.';
        } catch (Throwable $e) {
            $err = $e->getMessage();
        }
    }

    // Actualizar
    if ($accion === 'actualizar') {
        try {
            $id = (int)$_POST['id'];
            $activo = isset($_POST['activo']) ? 1 : 0;
            $rol = $_POST['rol'] ?? 'cliente';
            $empresa_id = null;
            if (in_array($rol, ['empresa', 'recolector'], true)) {
                $empresa_id = ($_POST['empresa_id'] ?? '') !== '' ? (int)$_POST['empresa_id'] : null;
            }

            $st = $mysqli->prepare("UPDATE usuarios SET
                nombres=?, apellidos=?, tdoc=?, ndoc=?, correo=?, pais=?, ciudad=?, barrio=?, direccion=?, telefono=?, whatsapp=?, rol=?, empresa_id=?, activo=?
                WHERE id=?");
            $st->bind_param(
                'ssssssssssssiiii',
                $_POST['nombres'],
                $_POST['apellidos'],
                $_POST['tdoc'],
                $_POST['ndoc'],
                $_POST['correo'],
                $_POST['pais'],
                $_POST['ciudad'],
                $_POST['barrio'],
                $_POST['direccion'],
                $_POST['telefono'],
                $_POST['whatsapp'],
                $rol,
                $empresa_id,
                $activo,
                $id
            );
            $st->execute();
            $st->close();

            // Cambio de contraseña (opcional)
            if (!empty($_POST['nueva_contrasena'])) {
                $hash = password_hash($_POST['nueva_contrasena'], PASSWORD_BCRYPT);
                $st2 = $mysqli->prepare("UPDATE usuarios SET contrasena=? WHERE id=?");
                $st2->bind_param('si', $hash, $id);
                $st2->execute();
                $st2->close();
            }
            $msg = 'Usuario actualizado.';
        } catch (Throwable $e) {
            $err = $e->getMessage();
        }
    }

    // Eliminar
    if ($accion === 'eliminar') {
        try {
            $id = (int)$_POST['id'];
            // evita que el admin se elimine a sí mismo accidentalmente
            if ($id === (int)($_SESSION['usuario']['id'] ?? 0)) {
                throw new Exception('No puedes eliminar tu propio usuario.');
            }
            $st = $mysqli->prepare("DELETE FROM usuarios WHERE id=?");
            $st->bind_param('i', $id);
            $st->execute();
            $st->close();
            $msg = 'Usuario eliminado.';
        } catch (Throwable $e) {
            $err = $e->getMessage();
        }
    }
}

// Si viene ?edit=ID, cargamos datos para el formulario
$edit_id = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$USER = null;
if ($edit_id > 0) {
    $st = $mysqli->prepare("SELECT * FROM usuarios WHERE id=?");
    $st->bind_param('i', $edit_id);
    $st->execute();
    $USER = $st->get_result()->fetch_assoc();
    $st->close();
}

// Listado de usuarios
$lista = $mysqli->query("SELECT u.*, e.nombre AS empresa_nombre
                         FROM usuarios u
                         LEFT JOIN empresas e ON e.id=u.empresa_id
                         ORDER BY u.id DESC");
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
        <div class="cardbar-center"><span class="link-top muted">Usuarios</span></div>
        <div class="cardbar-right"><a class="link-top" href="index.php?ruta=perfil">Mi Perfil</a></div>
    </div>

    <hr class="inner-divider">

    <?php if ($msg): ?>
        <div class="card" style="border-color:#a5d6a7;background:#f1fff1"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>
    <?php if ($err): ?>
        <div class="card" style="border-color:#ef9a9a;background:#fff5f5"><?= htmlspecialchars($err) ?></div>
    <?php endif; ?>

    <!-- ===== Formulario Crear/Editar ===== -->
    <div class="card">
        <div class="card-title"><?= $USER ? 'Editar usuario' : 'Crear usuario' ?></div>
        <form method="post" class="prog-form" autocomplete="off">
            <input type="hidden" name="accion" value="<?= $USER ? 'actualizar' : 'crear' ?>">
            <?php if ($USER): ?>
                <input type="hidden" name="id" value="<?= (int)$USER['id'] ?>">
            <?php endif; ?>

            <div class="form-row">
                <div class="form-col">
                    <label class="form-label">Nombres</label>
                    <input type="text" name="nombres" required value="<?= htmlspecialchars($USER['nombres'] ?? '') ?>">
                </div>
                <div class="form-col">
                    <label class="form-label">Apellidos</label>
                    <input type="text" name="apellidos" required value="<?= htmlspecialchars($USER['apellidos'] ?? '') ?>">
                </div>

                <div class="form-col">
                    <label class="form-label">Tipo Doc</label>
                    <input type="text" name="tdoc" value="<?= htmlspecialchars($USER['tdoc'] ?? '') ?>">
                </div>
                <div class="form-col">
                    <label class="form-label">N° Doc</label>
                    <input type="text" name="ndoc" value="<?= htmlspecialchars($USER['ndoc'] ?? '') ?>">
                </div>

                <div class="form-col">
                    <label class="form-label">Correo</label>
                    <input type="email" name="correo" required value="<?= htmlspecialchars($USER['correo'] ?? '') ?>">
                </div>
                <div class="form-col">
                    <label class="form-label">Teléfono</label>
                    <input type="text" name="telefono" value="<?= htmlspecialchars($USER['telefono'] ?? '') ?>">
                </div>

                <div class="form-col">
                    <label class="form-label">WhatsApp</label>
                    <input type="text" name="whatsapp" value="<?= htmlspecialchars($USER['whatsapp'] ?? '') ?>">
                </div>
                <div class="form-col">
                    <label class="form-label">País</label>
                    <input type="text" name="pais" value="<?= htmlspecialchars($USER['pais'] ?? '') ?>">
                </div>

                <div class="form-col">
                    <label class="form-label">Ciudad</label>
                    <input type="text" name="ciudad" value="<?= htmlspecialchars($USER['ciudad'] ?? '') ?>">
                </div>
                <div class="form-col">
                    <label class="form-label">Barrio</label>
                    <input type="text" name="barrio" value="<?= htmlspecialchars($USER['barrio'] ?? '') ?>">
                </div>

                <div class="form-col form-full">
                    <label class="form-label">Dirección</label>
                    <input type="text" name="direccion" value="<?= htmlspecialchars($USER['direccion'] ?? '') ?>">
                </div>

                <div class="form-col">
                    <label class="form-label">Rol</label>
                    <select name="rol" id="rol-select" required onchange="toggleEmpresa()">
                        <?php
                        $roles = ['admin' => 'Administrador', 'cliente' => 'Cliente', 'empresa' => 'Empresa', 'recolector' => 'Recolector'];
                        $rolSel = $USER['rol'] ?? 'cliente';
                        foreach ($roles as $k => $v):
                        ?>
                            <option value="<?= $k ?>" <?= $rolSel === $k ? 'selected' : '' ?>><?= $v ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-col" id="empresa-col">
                    <label class="form-label">Empresa</label>
                    <select name="empresa_id">
                        <option value="">— Sin empresa —</option>
                        <?php foreach ($EMPRESAS as $id => $nom): ?>
                            <option value="<?= (int)$id ?>" <?= (int)($USER['empresa_id'] ?? 0) === (int)$id ? 'selected' : '' ?>>
                                <?= (int)$id ?> — <?= htmlspecialchars($nom) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-col form-full">
                    <label class="chk">
                        <input type="checkbox" name="activo" <?= ($USER ? ((int)$USER['activo'] ? 'checked' : '') : 'checked') ?>>
                        <span>Activo</span>
                    </label>
                </div>

                <?php if ($USER): ?>
                    <div class="form-col form-full">
                        <label class="form-label">Nueva contraseña (opcional)</label>
                        <input type="password" name="nueva_contrasena" placeholder="Deja en blanco si no deseas cambiarla">
                    </div>
                <?php else: ?>
                    <div class="form-col form-full">
                        <label class="form-label">Contraseña</label>
                        <input type="password" name="contrasena" required>
                    </div>
                <?php endif; ?>
            </div>

            <div style="margin-top:10px;display:flex;gap:8px;align-items:center">
                <button class="btn btn-primary" type="submit"><?= $USER ? 'Guardar cambios' : 'Crear usuario' ?></button>
                <?php if ($USER): ?>
                    <a class="btn btn-outline" href="index.php?ruta=admin_usuarios">Cancelar edición</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- ===== Listado ===== -->
    <div class="card">
        <div class="card-title">Usuarios registrados</div>
        <div style="overflow:auto">
            <table style="width:100%;border-collapse:collapse">
                <thead>
                    <tr style="text-align:left;border-bottom:1px solid #cfd8cf">
                        <th style="padding:6px">ID</th>
                        <th style="padding:6px">Nombre</th>
                        <th style="padding:6px">Correo</th>
                        <th style="padding:6px">Rol</th>
                        <th style="padding:6px">Empresa</th>
                        <th style="padding:6px">Activo</th>
                        <th style="padding:6px">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($u = $lista->fetch_assoc()): ?>
                        <tr style="border-top:1px solid #eee">
                            <td style="padding:6px"><?= (int)$u['id'] ?></td>
                            <td style="padding:6px"><?= htmlspecialchars(trim($u['nombres'] . ' ' . $u['apellidos'])) ?></td>
                            <td style="padding:6px"><?= htmlspecialchars($u['correo']) ?></td>
                            <td style="padding:6px"><?= htmlspecialchars($u['rol']) ?></td>
                            <td style="padding:6px"><?= htmlspecialchars($u['empresa_nombre'] ?? '') ?></td>
                            <td style="padding:6px"><?= ((int)$u['activo'] ? 'Sí' : 'No') ?></td>
                            <td style="padding:6px;white-space:nowrap">
                                <a class="btn btn-outline" href="index.php?ruta=admin_usuarios&edit=<?= (int)$u['id'] ?>">Editar</a>
                                <form method="post" style="display:inline" onsubmit="return confirm('¿Eliminar este usuario?');">
                                    <input type="hidden" name="accion" value="eliminar">
                                    <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                    <button class="btn btn-outline" type="submit">Eliminar</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    function toggleEmpresa() {
        var rol = document.getElementById('rol-select').value;
        var col = document.getElementById('empresa-col');
        if (rol === 'empresa' || rol === 'recolector') {
            col.style.display = '';
        } else {
            col.style.display = 'none';
            // opcional: limpiar el select
            var sel = col.querySelector('select');
            if (sel) sel.value = '';
        }
    }
    // estado inicial
    toggleEmpresa();
</script>