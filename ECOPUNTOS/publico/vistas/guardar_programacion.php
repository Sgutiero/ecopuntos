<?php
if (!isset($_SESSION['usuario'])) {
    header('Location: index.php?ruta=login');
    exit;
}
$uid = (int)$_SESSION['usuario']['id'];

function unicoTipoEmpresa($mysqli, $empresa_id)
{
    $q = $mysqli->prepare("SELECT rt.id, rt.nombre
        FROM empresa_tipos et JOIN residuo_tipos rt ON rt.id=et.tipo_id
        WHERE et.empresa_id=? ORDER BY rt.id");
    $q->bind_param('i', $empresa_id);
    $q->execute();
    $rows = $q->get_result()->fetch_all(MYSQLI_ASSOC);
    return $rows;
}

$empresa_id    = isset($_POST['empresa_id']) ? (int)$_POST['empresa_id'] : 0;
$tipo_id       = isset($_POST['tipo_id']) ? (int)$_POST['tipo_id'] : 0; // puede venir vacío
$fecha         = trim($_POST['fecha'] ?? '');
$hora          = trim($_POST['hora'] ?? '');
$ciudad_barrio = trim($_POST['ciudad_barrio'] ?? '');
$direccion     = trim($_POST['direccion'] ?? '');
$peso_aprox    = strlen($_POST['peso_aprox'] ?? '') ? (float)$_POST['peso_aprox'] : null;

$errores = [];

// Validación mínima
if (!$empresa_id)        $errores[] = 'Empresa requerida.';
if (!$fecha)             $errores[] = 'Fecha requerida.';
if (!$hora)              $errores[] = 'Hora requerida.';
if (!$ciudad_barrio)     $errores[] = 'Ciudad/Barrio requerido.';
if (!$direccion)         $errores[] = 'Dirección requerida.';

// Resolver tipo si no viene: si la empresa tiene un solo tipo, usarlo
if (!$tipo_id) {
    $tipos = unicoTipoEmpresa($mysqli, $empresa_id);
    if (count($tipos) === 1) {
        $tipo_id = (int)$tipos[0]['id'];
    } else {
        // si tiene varios, entonces sí exigimos elección
        if (count($tipos) > 1) {
            $errores[] = 'Tipo de recolección requerido.';
        } else {
            $errores[] = 'La empresa no tiene tipos configurados.';
        }
    }
}

// Validar que el tipo pertenece a la empresa
if ($empresa_id && $tipo_id) {
    $chk = $mysqli->prepare("SELECT 1 FROM empresa_tipos WHERE empresa_id=? AND tipo_id=?");
    $chk->bind_param('ii', $empresa_id, $tipo_id);
    $chk->execute();
    if (!$chk->get_result()->fetch_row()) {
        $errores[] = 'El tipo seleccionado no corresponde a la empresa.';
    }
}

if ($errores) {
?>
    <div class="page page-narrow">
        <div class="card">
            <div class="card-title">No se pudo programar</div>
            <ul>
                <?php foreach ($errores as $e) echo '<li>' . htmlspecialchars($e) . '</li>'; ?>
            </ul>
            <p><a class="btn btn-outline" href="index.php?ruta=programar">Volver</a></p>
        </div>
    </div>
<?php
    return;
}

// Procesar foto (opcional)
$nombreFoto = null;
if (!empty($_FILES['foto']['name']) && is_uploaded_file($_FILES['foto']['tmp_name'])) {
    $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) $ext = 'jpg';
    $dir = __DIR__ . '/../uploads';
    if (!is_dir($dir)) @mkdir($dir, 0777, true);
    $nombreFoto = 'usr_' . $uid . '_' . date('Ymd_His') . '.' . $ext;
    @move_uploaded_file($_FILES['foto']['tmp_name'], $dir . '/' . $nombreFoto);
}

// Convertir hora a minutos desde medianoche (SMALLINT)
list($hh, $mm) = array_pad(explode(':', $hora, 2), 2, '0');
$turno = (int)$hh * 60 + (int)$mm;

// Insertar recolección
$ins = $mysqli->prepare("INSERT INTO recolecciones
(usuario_id, empresa_id, tipo_id, subtipo_id, modalidad, fecha_programada, hora_turno, localidad_id, direccion_servicio, lat, lng, peso_kg, puntos, evidencia_foto_usr, estado, observaciones)
VALUES(?, ?, ?, NULL, 'Programada', ?, ?, NULL, ?, NULL, NULL, ?, NULL, ?, 'programada', NULL)");
$ins->bind_param(
    'iiisisss',
    $uid,
    $empresa_id,
    $tipo_id,
    $fecha,
    $turno,
    $direccion,
    $peso_aprox,
    $nombreFoto
);
$ins->execute();
$rec_id = $ins->insert_id;

// Guardar ciudad/barrio como observación rápida (opcional: si prefieres, crea campo dedicado)
$upd = $mysqli->prepare("UPDATE recolecciones SET observaciones=? WHERE id=?");
$obs = 'Ciudad/Barrio: ' . $ciudad_barrio;
$upd->bind_param('si', $obs, $rec_id);
$upd->execute();

// Redirigir al vale
header('Location: index.php?ruta=vale_recoleccion&id=' . (int)$rec_id);
exit;
