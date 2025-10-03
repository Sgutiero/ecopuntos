<?php
/* Este archivo se incluye a través del router con ?ruta=guardar_pqrs
   Procesa el POST y redirige de vuelta a /?ruta=pqrs con un mensaje. */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/config.php';

/* Solo acepta POST */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['flash'] = 'Acceso inválido.';
    header('Location: index.php?ruta=pqrs');
    exit;
}

/* Datos */
$usuario_id = isset($_POST['usuario_id']) ? (int) $_POST['usuario_id'] : 0;
$tipo       = trim($_POST['tipo'] ?? '');
$mensaje    = trim($_POST['mensaje'] ?? '');

$tipos_validos = ['peticion', 'queja', 'reclamo', 'sugerencia'];

/* Validaciones básicas */
if ($usuario_id <= 0 || !in_array($tipo, $tipos_validos, true) || $mensaje === '') {
    $_SESSION['flash'] = 'Por favor completa todos los campos.';
    header('Location: index.php?ruta=pqrs');
    exit;
}

/* Insertar en BD */
try {
    // Asegúrate de que $mysqli exista en includes/config.php
    $stmt = $mysqli->prepare("INSERT INTO pqrs (usuario_id, tipo, mensaje) VALUES (?,?,?)");
    if (!$stmt) {
        throw new Exception('Error al preparar la consulta: ' . $mysqli->error);
    }
    $stmt->bind_param('iss', $usuario_id, $tipo, $mensaje);
    $stmt->execute();
    $stmt->close();

    $_SESSION['flash'] = '¡Tu solicitud fue enviada correctamente!';
} catch (Throwable $e) {
    $_SESSION['flash'] = 'No se pudo enviar tu solicitud: ' . $e->getMessage();
}

/* Volver al formulario */
header('Location: index.php?ruta=pqrs');
exit;
