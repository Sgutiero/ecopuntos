<?php
// publico/vistas/hacer_canje.php
if (!isset($_SESSION['usuario'])) {
    header('Location: index.php?ruta=login');
    exit;
}
require_once __DIR__ . '/../includes/config.php';

$uid = (int)($_SESSION['usuario']['id'] ?? 0);
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: index.php?ruta=canjear');
    exit;
}

$tienda_id     = (int)($_POST['tienda_id'] ?? 0);
$tienda_nombre = trim($_POST['tienda_nombre'] ?? 'Tienda');
$premio_titulo = trim($_POST['premio_titulo'] ?? 'Premio');
$costo_puntos  = (int)($_POST['costo_puntos'] ?? 0);

if ($tienda_id <= 0 || $costo_puntos <= 0) {
    $_SESSION['flash'] = ['tipo' => 'error', 'msg' => 'Datos de canje inválidos.'];
    header('Location: index.php?ruta=canjear');
    exit;
}

/* Saldo actual */
$saldo = 0;
$rs = $mysqli->query("SELECT COALESCE(MAX(saldo_posterior),0) AS s FROM puntos_movimientos WHERE usuario_id=" . $uid);
if ($r = $rs->fetch_assoc()) $saldo = (int)$r['s'];
$rs->close();

if ($saldo < $costo_puntos) {
    $_SESSION['flash'] = ['tipo' => 'error', 'msg' => 'No tienes puntos suficientes para este canje.'];
    header('Location: index.php?ruta=canjear');
    exit;
}

/* Genera código de canje */
$codigo = strtoupper(substr(md5($uid . $premio_titulo . microtime(true)), 0, 10));

/* Inserta en canjes */
$ins = $mysqli->prepare("INSERT INTO canjes(usuario_id, tienda_id, puntos, codigo, creado_en) VALUES (?,?,?,?, NOW())");
$ins->bind_param('iiis', $uid, $tienda_id, $costo_puntos, $codigo);
$ins->execute();
$canje_id = $ins->insert_id;
$ins->close();

/* Movimiento de puntos (negativo) */
$nuevo_saldo = $saldo - $costo_puntos;
$mot = $mysqli->prepare("
  INSERT INTO puntos_movimientos(usuario_id, recoleccion_id, tipo, puntos, saldo_posterior, creado_en)
  VALUES (?, NULL, 'canje', ?, ?, NOW())
");
$neg = -$costo_puntos;
$mot->bind_param('iii', $uid, $neg, $nuevo_saldo);
$mot->execute();
$mot->close();

/* Mensaje OK */
$_SESSION['flash'] = ['tipo' => 'ok', 'msg' => "¡Canje realizado! Código: {$codigo} — Presenta este código en {$tienda_nombre} para tu '{$premio_titulo}'."];
header('Location: index.php?ruta=canjear');
exit;
