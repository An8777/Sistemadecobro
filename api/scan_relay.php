<?php
require_once 'db.php';
$db = getDB();
$method = $_SERVER['REQUEST_METHOD'];

$db->query("CREATE TABLE IF NOT EXISTS scan_queue (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(100) NOT NULL,
    sesion_id VARCHAR(50) NOT NULL,
    usado TINYINT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $codigo = $db->real_escape_string($data['codigo'] ?? '');
    $sesion_id = $db->real_escape_string($data['sesion_id'] ?? 'default');
    if ($codigo) {
        $db->query("DELETE FROM scan_queue WHERE usado=0"); // limpiar pendientes
        $db->query("INSERT INTO scan_queue (codigo, sesion_id) VALUES ('$codigo','$sesion_id')");
        echo json_encode(['ok' => true]);
    } else {
        echo json_encode(['error' => 'Código vacío']);
    }
} elseif ($method === 'GET') {
    // La laptop recibe cualquier código pendiente sin importar sesion_id
    $res = $db->query("SELECT * FROM scan_queue WHERE usado=0 ORDER BY id DESC LIMIT 1");
    $row = $res->fetch_assoc();
    if ($row) {
        $db->query("UPDATE scan_queue SET usado=1 WHERE id=".(int)$row['id']);
        echo json_encode(['codigo' => $row['codigo']]);
    } else {
        echo json_encode(['codigo' => null]);
    }
} elseif ($method === 'DELETE') {
    $db->query("DELETE FROM scan_queue WHERE usado=1");
    echo json_encode(['ok' => true]);
}
$db->close();
