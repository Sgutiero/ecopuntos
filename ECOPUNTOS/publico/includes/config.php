<?php
/* ============================================================
   Conexión + creación de BD y tablas mínimas (si no existen)
   ============================================================ */
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'ecopuntos_db');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS);
$mysqli->set_charset('utf8mb4');
$mysqli->query("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
$mysqli->select_db(DB_NAME);

/* ============================================================
   Banderas e integración WhatsApp (puedes dejarlas en false)
   ============================================================ */
define('WPP_ENABLED', false);                 // Coloca true cuando ya tengas credenciales reales
define('WPP_PROVIDER', 'twilio');             // 'twilio' o 'meta' (WhatsApp Cloud API)
define('WPP_FROM',   'whatsapp:+1XXXXXXXXXX'); // Remitente (Twilio)
define('WPP_SID',    'ACXXXXXXXXXXXXXXXXXXXXXXXXXXXX'); // SID (Twilio)
define('WPP_TOKEN',  'XXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX'); // Token (Twilio)

/* ============================================================
   ESQUEMA BASE (igual al que ya veníamos usando) + ajustes
   ============================================================ */
$schema = <<<SQL
CREATE TABLE IF NOT EXISTS residuo_tipos(
  id TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(32) NOT NULL UNIQUE,
  nombre VARCHAR(64) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS residuo_subtipos(
  id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tipo_id TINYINT UNSIGNED NOT NULL,
  codigo VARCHAR(32) NOT NULL,
  nombre VARCHAR(64) NOT NULL,
  UNIQUE KEY uk_subtipo (tipo_id,codigo),
  CONSTRAINT fk_subtipo_tipo FOREIGN KEY (tipo_id) REFERENCES residuo_tipos(id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS localidades(
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ciudad VARCHAR(80) NOT NULL,
  nombre VARCHAR(80) NOT NULL,
  UNIQUE KEY uk_loc (ciudad,nombre)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS localidad_horario_organicos(
  localidad_id INT UNSIGNED NOT NULL PRIMARY KEY,
  dia_semana TINYINT UNSIGNED NOT NULL,
  CONSTRAINT fk_loc_org FOREIGN KEY (localidad_id) REFERENCES localidades(id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS empresas(
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(120) NOT NULL UNIQUE,
  ciudad_base VARCHAR(80),
  email VARCHAR(120),
  telefono VARCHAR(30),
  activo TINYINT(1) NOT NULL DEFAULT 1,
  creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS empresa_tipos(
  empresa_id INT UNSIGNED NOT NULL,
  tipo_id TINYINT UNSIGNED NOT NULL,
  por_semana TINYINT UNSIGNED NOT NULL DEFAULT 0,
  por_mes TINYINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (empresa_id,tipo_id),
  CONSTRAINT fk_et_emp FOREIGN KEY (empresa_id) REFERENCES empresas(id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_et_tipo FOREIGN KEY (tipo_id) REFERENCES residuo_tipos(id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS usuarios(
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombres VARCHAR(80) NOT NULL,
  apellidos VARCHAR(80) NOT NULL,
  tdoc VARCHAR(10),
  ndoc VARCHAR(30),
  correo VARCHAR(120) NOT NULL UNIQUE,
  pais VARCHAR(60),
  ciudad VARCHAR(60),
  barrio VARCHAR(60),
  direccion VARCHAR(120),
  telefono VARCHAR(30),
  whatsapp VARCHAR(30),
  foto VARCHAR(255) NULL,
  rol ENUM('admin','cliente','empresa','recolector') NOT NULL DEFAULT 'cliente',
  empresa_id INT UNSIGNED NULL,
  contrasena VARCHAR(255) NOT NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_user_emp FOREIGN KEY (empresa_id) REFERENCES empresas(id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  UNIQUE KEY uk_doc (tdoc,ndoc)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS recolecciones(
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT UNSIGNED NOT NULL,
  empresa_id INT UNSIGNED NOT NULL,
  balde_id INT UNSIGNED NULL,
  tipo_id TINYINT UNSIGNED NOT NULL,
  subtipo_id SMALLINT UNSIGNED NULL,
  modalidad ENUM('Programada','Por demanda') NOT NULL,
  fecha_programada DATE NOT NULL,
  hora_turno SMALLINT UNSIGNED NULL,
  localidad_id INT UNSIGNED NULL,
  direccion_servicio VARCHAR(160) NULL,
  lat DECIMAL(10,7) NULL,
  lng DECIMAL(10,7) NULL,
  peso_kg DECIMAL(8,2) DEFAULT NULL,
  puntos INT DEFAULT NULL,
  evidencia_foto_usr VARCHAR(255) NULL,
  evidencia_foto_rec VARCHAR(255) NULL,
  intercambio_balde TINYINT(1) NOT NULL DEFAULT 0,
  estado ENUM('programada','en_ruta','completada','cancelada','no_realizada') NOT NULL DEFAULT 'programada',
  observaciones VARCHAR(255) NULL,
  creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_rec_user FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_rec_emp FOREIGN KEY (empresa_id) REFERENCES empresas(id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_rec_balde FOREIGN KEY (balde_id) REFERENCES baldes(id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_rec_tipo FOREIGN KEY (tipo_id) REFERENCES residuo_tipos(id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_rec_sub FOREIGN KEY (subtipo_id) REFERENCES residuo_subtipos(id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_rec_loc FOREIGN KEY (localidad_id) REFERENCES localidades(id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  INDEX idx_rec_user_fecha (usuario_id, fecha_programada),
  INDEX idx_rec_tipo_fecha (tipo_id, fecha_programada)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS puntos_config(
  id TINYINT UNSIGNED PRIMARY KEY,
  puntos_por_kg INT NOT NULL DEFAULT 50,
  puntos_por_100g INT NOT NULL DEFAULT 5,
  vigente_desde DATE NOT NULL DEFAULT (CURRENT_DATE),
  vigente_hasta DATE NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS puntos_movimientos(
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT UNSIGNED NOT NULL,
  recoleccion_id BIGINT UNSIGNED NULL,
  tipo ENUM('abono','canje','ajuste') NOT NULL,
  puntos INT NOT NULL,
  saldo_posterior INT NOT NULL,
  creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_pm_user FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_pm_rec FOREIGN KEY (recoleccion_id) REFERENCES recolecciones(id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  INDEX idx_pm_user (usuario_id, creado_en)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS tiendas(
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(120) NOT NULL,
  ciudad VARCHAR(80),
  activo TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uk_tienda (nombre,ciudad)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS canjes(
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT UNSIGNED NOT NULL,
  tienda_id INT UNSIGNED NOT NULL,
  puntos INT NOT NULL,
  codigo VARCHAR(40) NOT NULL,
  creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_canje_user FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_canje_tienda FOREIGN KEY (tienda_id) REFERENCES tiendas(id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  UNIQUE KEY uk_codigo (codigo)
) ENGINE=InnoDB;

/* Baldes (inventario asignado a usuarios) */
CREATE TABLE IF NOT EXISTS baldes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT UNSIGNED NOT NULL,
  empresa_id INT UNSIGNED NULL,
  serial VARCHAR(40) NOT NULL UNIQUE,
  entregado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  CONSTRAINT fk_balde_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_balde_empresa FOREIGN KEY (empresa_id) REFERENCES empresas(id)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

/* NOTIFICACIONES (puede ya existir; la mantenemos también en SQL dedicado) */
CREATE TABLE IF NOT EXISTS notificaciones (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT UNSIGNED NULL,
  recoleccion_id BIGINT UNSIGNED NULL,
  telefono VARCHAR(30) NULL,
  canal ENUM('whatsapp','sms','email') NOT NULL DEFAULT 'whatsapp',
  mensaje TEXT NOT NULL,
  programada_en DATETIME NOT NULL,
  intento TINYINT UNSIGNED NOT NULL DEFAULT 0,
  estado ENUM('pendiente','enviado','error') NOT NULL DEFAULT 'pendiente',
  provider_msg_id VARCHAR(80) NULL,
  creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_notif_user FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_notif_rec FOREIGN KEY (recoleccion_id) REFERENCES recolecciones(id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  INDEX idx_notif_estado (estado, programada_en),
  INDEX idx_notif_rec (recoleccion_id),
  INDEX idx_notif_user (usuario_id)
) ENGINE=InnoDB;
SQL;

$mysqli->multi_query($schema);
while ($mysqli->more_results() && $mysqli->next_result()) {
}

/* Semillas mínimas */
$mysqli->query("INSERT IGNORE INTO puntos_config(id,puntos_por_kg,puntos_por_100g,vigente_desde) VALUES(1,50,5,CURRENT_DATE)");
$mysqli->query("INSERT IGNORE INTO residuo_tipos(id,codigo,nombre) VALUES
 (1,'organico','Orgánico'),(2,'inorganico','Inorgánico reciclable'),(3,'peligroso','Peligroso')");
$mysqli->query("INSERT IGNORE INTO residuo_subtipos(tipo_id,codigo,nombre) VALUES
 (1,'FO','Fracción orgánica de cocina'),(1,'FV','Fracción vegetal'),
 (2,'PAPEL','Papel y cartón'),(2,'PLAST','Plásticos'),(2,'VIDRIO','Vidrio'),
 (3,'BATERIAS','Baterías y pilas')");

$mysqli->query("INSERT IGNORE INTO empresas(id,nombre,ciudad_base,email,telefono) VALUES
 (1,'BIOCICLO S.A.S.','Ciudad Demo','contacto@biociclo.local','3000000001'),
 (2,'RECICLA+ LTDA.','Ciudad Demo','contacto@reciclamas.local','3000000002'),
 (3,'ECOSEGUR S.A.','Ciudad Demo','contacto@ecosegur.local','3000000003')");

$mysqli->query("INSERT IGNORE INTO empresa_tipos(empresa_id,tipo_id,por_semana,por_mes) VALUES
 (1,1,1,0),(2,2,2,0),(3,3,0,1)");

$mysqli->query("INSERT IGNORE INTO localidades(id,ciudad,nombre) VALUES
 (1,'Ciudad Demo','Centro'),(2,'Ciudad Demo','Norte')");

$mysqli->query("INSERT IGNORE INTO localidad_horario_organicos(localidad_id,dia_semana) VALUES (1,2),(2,4)");

/* Admin por defecto */
$adminEmail = 'admin@ecopuntos.local';
$st = $mysqli->prepare("SELECT id FROM usuarios WHERE correo=?");
$st->bind_param('s', $adminEmail);
$st->execute();
$st->store_result();
if ($st->num_rows === 0) {
  $pass = password_hash('admin123', PASSWORD_BCRYPT);
  $ins = $mysqli->prepare("INSERT INTO usuarios(nombres,apellidos,correo,rol,contrasena) VALUES('Admin','General',?,'admin',?)");
  $ins->bind_param('ss', $adminEmail, $pass);
  $ins->execute();
}
$st->close();

/* Sesión */
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
