<?php
$mensaje = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $correo = trim($_POST['correo'] ?? '');
  $pass   = $_POST['contrasena'] ?? '';

  $stmt = $mysqli->prepare("SELECT id,nombres,apellidos,rol,contrasena,foto FROM usuarios WHERE correo=? LIMIT 1");
  $stmt->bind_param('s', $correo);
  $stmt->execute();
  $res = $stmt->get_result();
  if ($fila = $res->fetch_assoc()) {
    if (password_verify($pass, $fila['contrasena'])) {
      $_SESSION['usuario'] = [
        'id' => $fila['id'],
        'nombres' => $fila['nombres'],
        'apellidos' => $fila['apellidos'],
        'nombre' => $fila['nombres'] . ' ' . $fila['apellidos'],
        'rol' => $fila['rol'],
        'foto' => $fila['foto'] ?? null
      ];
      header('Location: index.php?ruta=dashboard');
      exit;
    }
  }
  $mensaje = 'Credenciales inválidas';
}
?>
<div class="page-toolbar">
  <a class="btn-back btn-back--sm" href="index.php?ruta=inicio" title="Volver al inicio">← Atrás</a>
</div>

<div class="page">
  <?php include __DIR__ . '/../includes/brand_block.php'; ?>

  <section class="login-wrap">
    <img src="assets/img/logo.png" alt="Logo ECOPUNTOS" class="logo-big">
    <h1>Inicio Sesión</h1>

    <?php if ($mensaje): ?>
      <div class="alert" style="background:#ffecec;border:1px solid #f5b1b1;color:#7a1717;padding:10px;border-radius:10px;margin-bottom:12px">
        <?= htmlspecialchars($mensaje) ?>
      </div>
    <?php endif; ?>

    <form method="post" autocomplete="off">
      <input type="email" name="correo" placeholder="E-mail" required style="margin-bottom:10px">
      <div class="field-pass" style="margin-bottom:12px">
        <input id="contrasena" type="password" name="contrasena" placeholder="Contraseña" required>
        <button class="eye" type="button" onclick="(function(){const p=document.getElementById('contrasena'); p.type=(p.type==='password')?'text':'password';})()">👁</button>
      </div>
      <div style="text-align:center;">
        <button class="btn btn-primary" type="submit">Iniciar Sesión</button>
      </div>
      <div class="forgot"><a href="#" style="color:#2f6f2f;font-weight:600;text-decoration:underline;">¿Olvidaste tu contraseña?</a></div>
    </form>
  </section>
</div>