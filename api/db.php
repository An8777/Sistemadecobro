<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'sistema_cobro');

function getDB() {
    date_default_timezone_set('America/Mexico_City');
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS);
    if ($conn->connect_error) {
        http_response_code(500);
        die(json_encode(['error' => 'Error de conexión: ' . $conn->connect_error]));
    }
    $conn->query("CREATE DATABASE IF NOT EXISTS " . DB_NAME . " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $conn->select_db(DB_NAME);

    $conn->query("CREATE TABLE IF NOT EXISTS usuarios (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(100) NOT NULL,
        usuario VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        rol ENUM('admin','vendedor') DEFAULT 'vendedor',
        activo TINYINT DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Admin por defecto: usuario=admin, password=admin123
    $check = $conn->query("SELECT id FROM usuarios WHERE usuario='admin'");
    if ($check->num_rows === 0) {
        $pass = password_hash('admin123', PASSWORD_DEFAULT);
        $conn->query("INSERT INTO usuarios (nombre, usuario, password, rol) VALUES ('Administrador','admin','$pass','admin')");
    }

    // Usuario FernandoVazquez — se crea o actualiza siempre para garantizar acceso
    $pass2 = password_hash('Vazques123', PASSWORD_DEFAULT);
    $conn->query("INSERT INTO usuarios (nombre, usuario, password, rol, activo)
        VALUES ('Fernando Vazquez','FernandoVazquez','$pass2','admin',1)
        ON DUPLICATE KEY UPDATE password='$pass2', activo=1, rol='admin'");

    $conn->query("CREATE TABLE IF NOT EXISTS metas (
        id INT AUTO_INCREMENT PRIMARY KEY,
        usuario_id INT NOT NULL,
        fecha DATE NOT NULL,
        meta DECIMAL(10,2) NOT NULL,
        UNIQUE KEY unica_meta (usuario_id, fecha)
    )");

    $conn->query("CREATE TABLE IF NOT EXISTS cierres_caja (
        id INT AUTO_INCREMENT PRIMARY KEY,
        usuario_id INT NOT NULL,
        fecha DATE NOT NULL,
        total_sistema DECIMAL(10,2) NOT NULL,
        total_efectivo_sistema DECIMAL(10,2) NOT NULL,
        monto_contado DECIMAL(10,2) NOT NULL,
        diferencia DECIMAL(10,2) NOT NULL,
        nota TEXT,
        nota_admin TEXT,
        estado ENUM('pendiente','revisado') DEFAULT 'pendiente',
        hora_inicio VARCHAR(20) DEFAULT NULL,
        hora_fin VARCHAR(20) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY cierre_dia (usuario_id, fecha)
    )");

    $conn->query("CREATE TABLE IF NOT EXISTS productos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        codigo VARCHAR(50),
        nombre VARCHAR(150) NOT NULL,
        precio DECIMAL(10,2) NOT NULL,
        stock INT DEFAULT 0,
        unidad VARCHAR(50) DEFAULT 'Unidades',
        combo_cant INT DEFAULT 0,
        combo_precio DECIMAL(10,2) DEFAULT 0,
        categoria VARCHAR(80),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $conn->query("CREATE TABLE IF NOT EXISTS producto_ingredientes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        producto_id INT NOT NULL,
        ingrediente_id INT NOT NULL,
        cantidad INT DEFAULT 1,
        FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE CASCADE,
        FOREIGN KEY (ingrediente_id) REFERENCES productos(id) ON DELETE CASCADE
    )");

    $conn->query("CREATE TABLE IF NOT EXISTS ventas (
        id INT AUTO_INCREMENT PRIMARY KEY,
        usuario_id INT DEFAULT NULL,
        fecha DATETIME NOT NULL,
        total DECIMAL(10,2) NOT NULL,
        metodo VARCHAR(30) NOT NULL,
        recibido DECIMAL(10,2) DEFAULT 0,
        cambio DECIMAL(10,2) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Agregar columna usuario_id si no existe (para bases de datos antiguas)
    $cols = $conn->query("SHOW COLUMNS FROM ventas LIKE 'usuario_id'");
    if ($cols->num_rows === 0) {
        $conn->query("ALTER TABLE ventas ADD COLUMN usuario_id INT DEFAULT NULL AFTER id");
    }

    // Agregar columna unidad a productos si no existe
    $cu = $conn->query("SHOW COLUMNS FROM productos LIKE 'unidad'");
    if ($cu->num_rows === 0) {
        $conn->query("ALTER TABLE productos ADD COLUMN unidad VARCHAR(50) DEFAULT 'Unidades' AFTER stock");
    }
    // Agregar columnas combo a productos si no existen
    $cc = $conn->query("SHOW COLUMNS FROM productos LIKE 'combo_cant'");
    if ($cc->num_rows === 0) {
        $conn->query("ALTER TABLE productos ADD COLUMN combo_cant INT DEFAULT 0 AFTER unidad");
        $conn->query("ALTER TABLE productos ADD COLUMN combo_precio DECIMAL(10,2) DEFAULT 0 AFTER combo_cant");
    }

    // Agregar hora_inicio y hora_fin a cierres_caja si no existen
    $c1 = $conn->query("SHOW COLUMNS FROM cierres_caja LIKE 'hora_inicio'");
    if ($c1->num_rows === 0) {
        $conn->query("ALTER TABLE cierres_caja ADD COLUMN hora_inicio VARCHAR(20) DEFAULT NULL");
        $conn->query("ALTER TABLE cierres_caja ADD COLUMN hora_fin VARCHAR(20) DEFAULT NULL");
    }

    $conn->query("CREATE TABLE IF NOT EXISTS venta_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        venta_id INT NOT NULL,
        producto_id INT,
        nombre VARCHAR(150) NOT NULL,
        precio DECIMAL(10,2) NOT NULL,
        cantidad INT NOT NULL,
        subtotal DECIMAL(10,2) NOT NULL,
        FOREIGN KEY (venta_id) REFERENCES ventas(id) ON DELETE CASCADE
    )");

    $conn->set_charset('utf8mb4');
    return $conn;
}

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }
