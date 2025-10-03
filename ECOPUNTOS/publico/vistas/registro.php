<?php
$mensaje_ok = '';
$mensaje_err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombres   = trim($_POST['nombres'] ?? '');
    $apellidos = trim($_POST['apellidos'] ?? '');
    $tdoc      = trim($_POST['tdoc'] ?? '');
    $ndoc      = trim($_POST['ndoc'] ?? '');
    $correo    = trim($_POST['correo'] ?? '');
    $pais      = trim($_POST['pais'] ?? '');
    $ciudad    = trim($_POST['ciudad'] ?? '');
    $direccion = trim($_POST['direccion'] ?? '');
    $telefono  = trim($_POST['telefono'] ?? '');
    $whatsapp  = trim($_POST['whatsapp'] ?? '');
    $pass1     = $_POST['contrasena']  ?? '';
    $pass2     = $_POST['contrasena2'] ?? '';
    $acepto    = isset($_POST['acepto']);

    if (!$acepto)          $mensaje_err = 'Debes aceptar términos y condiciones.';
    elseif ($pass1 !== $pass2) $mensaje_err = 'Las contraseñas no coinciden.';
    elseif (strlen($pass1) < 8) $mensaje_err = 'La contraseña debe tener al menos 8 caracteres.';
    else {
        try {
            $st = $mysqli->prepare("SELECT id FROM usuarios WHERE correo=? OR (tdoc=? AND ndoc=?) LIMIT 1");
            $st->bind_param('sss', $correo, $tdoc, $ndoc);
            $st->execute();
            if ($st->get_result()->fetch_assoc()) {
                $mensaje_err = 'Ya existe un usuario con ese correo o documento.';
            } else {
                $hash = password_hash($pass1, PASSWORD_BCRYPT);
                $rol  = 'cliente';
                $ins = $mysqli->prepare("INSERT INTO usuarios(nombres,apellidos,tdoc,ndoc,correo,pais,ciudad,direccion,telefono,whatsapp,contrasena,rol) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)");
                $ins->bind_param('ssssssssssss', $nombres, $apellidos, $tdoc, $ndoc, $correo, $pais, $ciudad, $direccion, $telefono, $whatsapp, $hash, $rol);
                $ins->execute();
                $mensaje_ok = 'Cuenta creada. Ya puedes iniciar sesión.';
            }
        } catch (Throwable $e) {
            $mensaje_err = 'Error en base de datos: ' . $e->getMessage();
        }
    }
}
?>
<div class="page-toolbar">
    <a class="btn-back" href="index.php?ruta=inicio">← Atrás</a>
</div>

<div class="page page-reg">
    <?php include __DIR__ . '/../includes/brand_block.php'; ?>

    <h1 class="reg-title">Crear Cuenta</h1>

    <?php if ($mensaje_ok): ?>
        <div class="alert" style="background:#e8fff2;border:1px solid #b7e3c6;color:#0a5b3e;padding:10px;border-radius:10px;margin-bottom:12px">
            <?= htmlspecialchars($mensaje_ok) ?>
        </div>
    <?php endif; ?>
    <?php if ($mensaje_err): ?>
        <div class="alert" style="background:#ffecec;border:1px solid #f5b1b1;color:#7a1717;padding:10px;border-radius:10px;margin-bottom:12px">
            <?= htmlspecialchars($mensaje_err) ?>
        </div>
    <?php endif; ?>

    <form method="post" autocomplete="off">
        <div class="form-grid">
            <div>
                <label>Nombres</label>
                <input type="text" name="nombres" placeholder="Nombres" required>

                <label>Tipo de documento</label>
                <div class="select-wrap">
                    <select name="tdoc" required>
                        <option value="" disabled selected>Selecciona</option>
                        <option value="CC">Cédula</option>
                        <option value="CE">Cédula Extranjería</option>
                        <option value="TI">Tarjeta Identidad</option>
                        <option value="PA">Pasaporte</option>
                    </select>
                </div>

                <label>País</label>
                <input type="text" name="pais" placeholder="País" required>

                <label>Dirección</label>
                <input type="text" name="direccion" placeholder="Dirección">
            </div>

            <div>
                <label>Apellidos</label>
                <input type="text" name="apellidos" placeholder="Apellidos" required>

                <label>Número de documento</label>
                <input type="text" name="ndoc" placeholder="Número de documento" required>

                <label>Ciudad</label>
                <input type="text" name="ciudad" placeholder="Ciudad" required>

                <label>Teléfono</label>
                <input type="tel" name="telefono" placeholder="Teléfono">
            </div>

            <div class="form-full">
                <label>WhatsApp</label>
                <input type="tel" name="whatsapp" placeholder="WhatsApp">
            </div>

            <div class="form-full">
                <label>Correo</label>
                <input type="email" name="correo" placeholder="Correo" required>
            </div>

            <div>
                <label>Contraseña</label>
                <div class="field-pass">
                    <input id="pass1" type="password" name="contrasena" placeholder="Contraseña" minlength="8" required>
                    <button class="eye" type="button" onclick="togglePass('pass1')">👁</button>
                </div>
            </div>
            <div>
                <label>Confirmar Contraseña</label>
                <div class="field-pass">
                    <input id="pass2" type="password" name="contrasena2" placeholder="Confirmar Contraseña" minlength="8" required>
                    <button class="eye" type="button" onclick="togglePass('pass2')">👁</button>
                </div>
            </div>

            <div class="form-full terms">
                <input type="checkbox" id="acepto" name="acepto" required>
                <label for="acepto">Acepto términos y condiciones</label>
            </div>

            <div class="form-full">
                <button class="btn btn-primary btn-block" type="submit">Crear Cuenta</button>
            </div>
        </div>
    </form>
</div>

<script>
    function togglePass(id) {
        const el = document.getElementById(id);
        el.type = (el.type === 'password') ? 'text' : 'password';
    }
</script>