<?php
require_once 'db.php';
$db = getDB();
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {

    case 'GET':
        $where = [];
        if (!empty($_GET['hoy'])) {
            $hoy = date('Y-m-d');
            $where[] = "DATE(v.fecha)='$hoy'";
        }
        if (!empty($_GET['usuario_id'])) {
            $uid_filter = (int)$_GET['usuario_id'];
            $where[] = "v.usuario_id=$uid_filter";
        }
        $whereSQL = count($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        $res = $db->query("SELECT v.*, u.nombre as usuario_nombre FROM ventas v LEFT JOIN usuarios u ON v.usuario_id = u.id $whereSQL ORDER BY v.fecha DESC");
        $ventas = [];
        while ($v = $res->fetch_assoc()) {
            $v['total']    = (float)$v['total'];
            $v['recibido'] = (float)$v['recibido'];
            $v['cambio']   = (float)$v['cambio'];
            $vid = (int)$v['id'];
            $items_res = $db->query("SELECT * FROM venta_items WHERE venta_id=$vid");
            $v['items'] = [];
            while ($item = $items_res->fetch_assoc()) {
                $item['precio']   = (float)$item['precio'];
                $item['cantidad'] = (int)$item['cantidad'];
                $item['subtotal'] = (float)$item['subtotal'];
                $v['items'][] = $item;
            }
            $ventas[] = $v;
        }
        echo json_encode($ventas);
        break;

    case 'POST':
        $data     = json_decode(file_get_contents('php://input'), true);
        $fecha    = $db->real_escape_string($data['fecha'] ?? date('Y-m-d H:i:s'));
        $total    = (float)($data['total'] ?? 0);
        $metodo   = $db->real_escape_string($data['metodo'] ?? 'efectivo');
        $recibido = (float)($data['recibido'] ?? $total);
        $cambio   = (float)($data['cambio'] ?? 0);
        $uid      = !empty($data['usuario_id']) ? (int)$data['usuario_id'] : 'NULL';
        $items    = $data['items'] ?? [];

        $db->query("INSERT INTO ventas (usuario_id, fecha, total, metodo, recibido, cambio)
                    VALUES ($uid,'$fecha',$total,'$metodo',$recibido,$cambio)");
        $venta_id = $db->insert_id;

        foreach ($items as $item) {
            $prod_id  = (int)($item['id'] ?? 0);
            $nombre   = $db->real_escape_string($item['nombre'] ?? '');
            $precio   = (float)($item['precio'] ?? 0);
            $cantidad = (int)($item['cantidad'] ?? 1);
            $subtotal = $precio * $cantidad;
            $db->query("INSERT INTO venta_items (venta_id, producto_id, nombre, precio, cantidad, subtotal)
                        VALUES ($venta_id,$prod_id,'$nombre',$precio,$cantidad,$subtotal)");
            if ($prod_id > 0) {
                $db->query("UPDATE productos SET stock = GREATEST(0, stock - $cantidad) WHERE id=$prod_id");
                // Descontar ingredientes si es producto compuesto
                $ings = $db->query("SELECT ingrediente_id, cantidad FROM producto_ingredientes WHERE producto_id=$prod_id");
                while ($ing = $ings->fetch_assoc()) {
                    $ing_id   = (int)$ing['ingrediente_id'];
                    $ing_cant = (int)$ing['cantidad'] * $cantidad;
                    $db->query("UPDATE productos SET stock = GREATEST(0, stock - $ing_cant) WHERE id=$ing_id");
                }
            }
        }
        echo json_encode(['id' => $venta_id, 'created' => true]);
        break;

    case 'DELETE':
        if (isset($_GET['borrar_todo'])) {
            $db->query("DELETE FROM venta_items");
            $db->query("DELETE FROM ventas");
            $db->query("ALTER TABLE ventas AUTO_INCREMENT = 1");
            echo json_encode(['deleted' => true]);
        } elseif (isset($_GET['id'])) {
            $id = (int)$_GET['id'];
            $db->query("DELETE FROM venta_items WHERE venta_id=$id");
            $db->query("DELETE FROM ventas WHERE id=$id");
            echo json_encode(['deleted' => true]);
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Parámetro requerido']);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(['error' => 'Método no permitido']);
}

$db->close();
