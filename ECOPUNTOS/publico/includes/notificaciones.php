<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/whatsapp.php';

/* Toma pendientes y los intenta enviar */
function procesar_notificaciones_pendientes(mysqli $db, $lote = 50)
{
    $sel = $db->prepare("
    SELECT id, usuario_id, recoleccion_id, telefono, canal, mensaje
    FROM notificaciones
    WHERE estado='pendiente'
      AND programada_en <= NOW()
    ORDER BY programada_en ASC, id ASC
    LIMIT ?
  ");
    $sel->bind_param('i', $lote);
    $sel->execute();
    $rs = $sel->get_result();

    while ($row = $rs->fetch_assoc()) {
        $id  = (int)$row['id'];
        $tel = trim($row['telefono'] ?? '');
        $msg = trim($row['mensaje'] ?? '');
        $canal = $row['canal'];

        if ($canal !== 'whatsapp' || $tel === '' || $msg === '') {
            $db->query("UPDATE notificaciones SET estado='error', intento=intento+1 WHERE id={$id}");
            continue;
        }

        $err = null;
        $resp = wpp_send($tel, $msg, $err);

        if ($resp['ok']) {
            $pid = $db->real_escape_string($resp['id'] ?? '');
            $db->query("UPDATE notificaciones SET estado='enviado', provider_msg_id='{$pid}', intento=intento+1 WHERE id={$id}");
        } else {
            $e = $db->real_escape_string((string)$err);
            $db->query("UPDATE notificaciones SET estado='error', provider_msg_id=NULL, intento=intento+1 WHERE id={$id}");
            // opcional: log en archivo
            // error_log(\"Notif {$id} error: {$e}\");
        }
    }
    $sel->close();
}
