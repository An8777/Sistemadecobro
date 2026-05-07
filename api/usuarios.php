<?php
require_once 'db.php';
$db = getDB();
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {

    case 'GET':
        $res = $db->query("SELECT id, nombre, usuario, rol, activo, created_at FROM usuarios ORDER BY id ASC");
        $rows = [];
        while ($r = $res->fetch_assoc()) { $rows[] = $r; }
        echo json_encode($rows);
        break;

    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        $nombre  = $db->real_escape_string($data['nombre'] ?? '');
        $usuario = $db->real_escape_string($data['usuario'] ?? '');
        $rol     = in_array($data['rol'] ?? '', ['admin','vendedor']) ? $data['rol'] : 'vendedor';
        $activo  = isset($data['activo']) ? (int)$data['activo'] : 1;

        if (!$nombre || !$usuario) {
            http_response_code(400); echo json_encode(['error' => 'Nombre y usuario requeridos']); break;
        }

        if (!empty($data['id'])) {
            $pid = (int)$data['id'];
            // Solo resetear contraseña
            if (!empty($data['_solo_password'])) {
                $pass = $db->real_escape_string(password_hash($data['password'], PASSWORD_DEFAULT));
                $db->query("UPDATE usuarios SET password='$pass' WHERE id=$pid");
                echo json_encode(['id' => $pid, 'updated' => true]);
                break;
            }
            // Actualizar datos completos
            // Actualizar datos completos
            if (!empty($data['password'])) {
                $pass = $db->real_escape_string(password_hash($data['password'], PASSWORD_DEFAULT));
                $db->query("UPDATE usuarios SET nombre='$nombre', usuario='$usuario', password='$pass', rol='$rol', activo=$activo WHERE id=$pid");
            } else {
                $db->query("UPDATE usuarios SET nombre='$nombre', usuario='$usuario', rol='$rol', activo=$activo WHERE id=$pid");
            }
            echo json_encode(['id' => $pid, 'updated' => true]);
        } else {
            if (empty($data['password'])) { http_response_code(400); echo json_encode(['error' => 'Contraseña requerida']); break; }
            $pass = $db->real_escape_string(password_hash($data['password'], PASSWORD_DEFAULT));
            $db->query("INSERT INTO usuarios (nombre, usuario, password, rol) VALUES ('$nombre','$usuario','$pass','$rol')");
            if ($db->errno === 1062) { http_response_code(400); echo json_encode(['error' => 'El usuario ya existe']); break; }
            echo json_encode(['id' => $db->insert_id, 'created' => true]);
        }
        break;

    case 'DELETE':
        $id = (int)($_GET['id'] ?? 0);
        if (!$id) { http_response_code(400); echo json_encode(['error' => 'ID requerido']); break; }
        $db->query("DELETE FROM usuarios WHERE id=$id AND usuario != 'admin'");
        echo json_encode(['deleted' => true]);
        break;

    default:
        http_response_code(405);
        echo json_encode(['error' => 'Método no permitido']);
}

$db->close();
