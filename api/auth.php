<?php
require_once 'db.php';
$db = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method === 'POST' && $action === 'login') {
    $data = json_decode(file_get_contents('php://input'), true);
    $usuario = $db->real_escape_string($data['usuario'] ?? '');
    $password = $data['password'] ?? '';
    $meta = (float)($data['meta'] ?? 0);

    $res = $db->query("SELECT * FROM usuarios WHERE usuario='$usuario' AND activo=1");
    $user = $res->fetch_assoc();

    if (!$user || !password_verify($password, $user['password'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Usuario o contraseña incorrectos']);
        exit();
    }

    // Guardar meta del día si se proporcionó
    if ($meta > 0) {
        $uid = (int)$user['id'];
        $hoy = date('Y-m-d');
        $db->query("INSERT INTO metas (usuario_id, fecha, meta) VALUES ($uid, '$hoy', $meta)
                    ON DUPLICATE KEY UPDATE meta=$meta");
    }

    unset($user['password']);
    echo json_encode(['ok' => true, 'user' => $user, 'meta' => $meta]);

} elseif ($method === 'GET' && $action === 'meta') {
    $uid = (int)($_GET['usuario_id'] ?? 0);
    $hoy = date('Y-m-d');
    $res = $db->query("SELECT meta FROM metas WHERE usuario_id=$uid AND fecha='$hoy'");
    $row = $res->fetch_assoc();
    echo json_encode(['meta' => $row ? (float)$row['meta'] : 0]);

} else {
    http_response_code(400);
    echo json_encode(['error' => 'Acción no válida']);
}

$db->close();
