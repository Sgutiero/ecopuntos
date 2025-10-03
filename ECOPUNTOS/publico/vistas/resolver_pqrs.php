<?php
if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? 'cliente') !== 'admin') {
    header('Location: index.php?ruta=dashboard');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php?ruta=admin_pqrs');
    exit;
}
$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if ($id > 0) {
    /** @var mysqli $mysqli */
    $stmt = $mysqli->prepare("UPDATE pqrs SET estado='resuelto' WHERE id=? LIMIT 1");
    $stmt->bind_param('i', $id);
    $stmt->execute();
}
header('Location: index.php?ruta=admin_pqrs');
exit;
