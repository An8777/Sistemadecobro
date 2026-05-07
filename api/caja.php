<?php
require_once 'db.php';
$db = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

switch ($method) {

    case 'GET':
        if ($action === 'resumen') {
            $uid  = (int)($_GET['usuario_id'] ?? 0);
            $rol  = $_GET['rol'] ?? 'vendedor';
            $hoy  = date('Y-m-d');
            // Admin ve todas las ventas del día; vendedor solo las suyas
            $filtro = ($rol === 'admin') ? "DATE(fecha)='$hoy'" : "DATE(fecha)='$hoy' AND usuario_id=$uid";
            $res  = $db->query("SELECT COALESCE(SUM(total),0) as total,
                                        COALESCE(SUM(CASE WHEN metodo='efectivo' THEN total ELSE 0 END),0) as efectivo,
                                        COALESCE(SUM(CASE WHEN metodo='tarjeta' THEN total ELSE 0 END),0) as tarjeta,
                                        COALESCE(SUM(CASE WHEN metodo='transferencia' THEN total ELSE 0 END),0) as transferencia,
                                        COUNT(*) as num_tx
                                 FROM ventas WHERE $filtro");
            $row  = $res->fetch_assoc();
            // Cierre ya registrado hoy?
            $res2 = $db->query("SELECT * FROM cierres_caja WHERE usuario_id=$uid AND fecha='$hoy'");
            $cierre = $res2->fetch_assoc();
            echo json_encode([
                'total_sistema'          => (float)$row['total'],
                'total_efectivo_sistema' => (float)$row['efectivo'],
                'tarjeta'                => (float)$row['tarjeta'],
                'transferencia'          => (float)$row['transferencia'],
                'num_tx'                 => (int)$row['num_tx'],
                'cierre'                 => $cierre ?: null
            ]);
        } else {
            // Listar todos los cierres (admin)
            $res = $db->query("SELECT c.*, u.nombre as usuario_nombre
                               FROM cierres_caja c
                               LEFT JOIN usuarios u ON c.usuario_id = u.id
                               ORDER BY c.fecha DESC, c.created_at DESC");
            $rows = [];
            while ($r = $res->fetch_assoc()) {
                $r['total_sistema']          = (float)$r['total_sistema'];
                $r['total_efectivo_sistema'] = (float)$r['total_efectivo_sistema'];
                $r['monto_contado']          = (float)$r['monto_contado'];
                $r['diferencia']             = (float)$r['diferencia'];
                $rows[] = $r;
            }
            echo json_encode($rows);
        }
        break;

    case 'POST':
        $data    = json_decode(file_get_contents('php://input'), true);
        $uid     = (int)($data['usuario_id'] ?? 0);
        $hoy     = date('Y-m-d');
        $contado = (float)($data['monto_contado'] ?? 0);
        $nota    = $db->real_escape_string($data['nota'] ?? '');
        $hora_inicio = $db->real_escape_string($data['hora_inicio'] ?? '');
        $hora_fin    = date('H:i:s');

        // Calcular totales del día
        $rol = $data['rol'] ?? 'vendedor';
        $filtro = ($rol === 'admin') ? "DATE(fecha)='$hoy'" : "DATE(fecha)='$hoy' AND usuario_id=$uid";
        $res = $db->query("SELECT COALESCE(SUM(total),0) as total,
                                   COALESCE(SUM(CASE WHEN metodo='efectivo' THEN total ELSE 0 END),0) as efectivo
                            FROM ventas WHERE $filtro");
        $row  = $res->fetch_assoc();
        $total_sis  = (float)$row['total'];
        $efec_sis   = (float)$row['efectivo'];
        $diferencia = $contado - $efec_sis;

        $db->query("INSERT INTO cierres_caja (usuario_id, fecha, total_sistema, total_efectivo_sistema, monto_contado, diferencia, nota, hora_inicio, hora_fin)
                    VALUES ($uid,'$hoy',$total_sis,$efec_sis,$contado,$diferencia,'$nota','$hora_inicio','$hora_fin')
                    ON DUPLICATE KEY UPDATE monto_contado=$contado, diferencia=$diferencia, nota='$nota', hora_fin='$hora_fin', estado='pendiente'");
        echo json_encode(['ok' => true, 'diferencia' => $diferencia, 'hora_fin' => $hora_fin]);
        break;

    case 'PUT':
        // Solo admin: agregar nota_admin y marcar revisado
        $data       = json_decode(file_get_contents('php://input'), true);
        $id         = (int)($data['id'] ?? 0);
        $nota_admin = $db->real_escape_string($data['nota_admin'] ?? '');
        $estado     = $data['estado'] === 'revisado' ? 'revisado' : 'pendiente';
        $db->query("UPDATE cierres_caja SET nota_admin='$nota_admin', estado='$estado' WHERE id=$id");
        echo json_encode(['ok' => true]);
        break;

    case 'DELETE':
        $action = $_GET['action'] ?? '';
        $uid = (int)($_GET['usuario_id'] ?? 0);
        $hoy = date('Y-m-d');
        if ($action === 'borrar_id') {
            $id = (int)($_GET['id'] ?? 0);
            $db->query("DELETE FROM cierres_caja WHERE id=$id");
        } else {
            // reabrir: borra el cierre de hoy del usuario
            $db->query("DELETE FROM cierres_caja WHERE usuario_id=$uid AND fecha='$hoy'");
        }
        echo json_encode(['ok' => true]);
        break;

    default:
        http_response_code(405);
        echo json_encode(['error' => 'Método no permitido']);
}

$db->close();
