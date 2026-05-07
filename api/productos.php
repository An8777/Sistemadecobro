<?php
require_once 'db.php';
$db = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

switch ($method) {

    // GET /api/productos.php  → listar todos
    case 'GET':
        $res = $db->query("SELECT * FROM productos ORDER BY nombre ASC");
        $rows = [];
        while ($row = $res->fetch_assoc()) {
            $row['precio']       = (float)$row['precio'];
            $row['stock']        = (int)$row['stock'];
            $row['combo_cant']   = (int)($row['combo_cant'] ?? 0);
            $row['combo_precio'] = (float)($row['combo_precio'] ?? 0);
            // Cargar ingredientes
            $pid = (int)$row['id'];
            $ing_res = $db->query("SELECT pi.ingrediente_id, pi.cantidad, p.nombre as ingrediente_nombre
                                   FROM producto_ingredientes pi
                                   JOIN productos p ON pi.ingrediente_id = p.id
                                   WHERE pi.producto_id = $pid");
            $row['ingredientes'] = [];
            while ($ing = $ing_res->fetch_assoc()) {
                $row['ingredientes'][] = ['id'=>(int)$ing['ingrediente_id'], 'nombre'=>$ing['ingrediente_nombre'], 'cantidad'=>(int)$ing['cantidad']];
            }
            $rows[] = $row;
        }
        echo json_encode($rows);
        break;

    // POST /api/productos.php  → crear o actualizar
    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        $codigo    = $db->real_escape_string($data['codigo'] ?? '');
        $nombre    = $db->real_escape_string($data['nombre'] ?? '');
        $precio    = (float)($data['precio'] ?? 0);
        $stock     = (int)($data['stock'] ?? 0);
        $unidad      = $db->real_escape_string($data['unidad'] ?? 'Unidades');
        $combo_cant  = (int)($data['combo_cant'] ?? 0);
        $combo_precio= (float)($data['combo_precio'] ?? 0);
        $categoria   = $db->real_escape_string($data['categoria'] ?? '');
        $ingredientes= $data['ingredientes'] ?? [];

        if (!$nombre || $precio < 0) {
            http_response_code(400);
            echo json_encode(['error' => 'Nombre y precio son requeridos']);
            break;
        }

        if (!empty($data['id'])) {
            $pid = (int)$data['id'];
            $db->query("UPDATE productos SET codigo='$codigo', nombre='$nombre', precio=$precio, stock=$stock, unidad='$unidad', combo_cant=$combo_cant, combo_precio=$combo_precio, categoria='$categoria' WHERE id=$pid");
        } else {
            $db->query("INSERT INTO productos (codigo, nombre, precio, stock, unidad, combo_cant, combo_precio, categoria) VALUES ('$codigo','$nombre',$precio,$stock,'$unidad',$combo_cant,$combo_precio,'$categoria')");
            $pid = $db->insert_id;
        }
        // Guardar ingredientes
        $db->query("DELETE FROM producto_ingredientes WHERE producto_id=$pid");
        foreach ($ingredientes as $ing) {
            $ing_id  = (int)($ing['id'] ?? 0);
            $ing_cant= (int)($ing['cantidad'] ?? 1);
            if ($ing_id > 0) {
                $db->query("INSERT INTO producto_ingredientes (producto_id, ingrediente_id, cantidad) VALUES ($pid, $ing_id, $ing_cant)");
            }
        }
        echo json_encode(['id' => $pid, 'updated' => true]);
        break;

    // DELETE /api/productos.php?id=X
    case 'DELETE':
        if (!$id) { http_response_code(400); echo json_encode(['error' => 'ID requerido']); break; }
        $db->query("DELETE FROM productos WHERE id=$id");
        echo json_encode(['deleted' => true]);
        break;

    default:
        http_response_code(405);
        echo json_encode(['error' => 'Método no permitido']);
}

$db->close();
