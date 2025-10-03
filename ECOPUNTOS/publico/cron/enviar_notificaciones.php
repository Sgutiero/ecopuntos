<?php
/* CRON: enviar notificaciones pendientes */
require_once __DIR__ . '/../includes/notificaciones.php';

try {
    procesar_notificaciones_pendientes($mysqli, 100); // procesa hasta 100 por corrida
    echo "[OK] Notificaciones procesadas " . date('Y-m-d H:i:s') . PHP_EOL;
} catch (Throwable $e) {
    echo "[ERROR] " . $e->getMessage() . PHP_EOL;
    http_response_code(500);
}
