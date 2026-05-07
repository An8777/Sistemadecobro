<?php
require_once 'db.php';
$db = getDB();

// Mostrar todos los usuarios
$res = $db->query("SELECT id, nombre, usuario, rol, activo FROM usuarios");
echo "<h3>Usuarios en BD:</h3><pre>";
while ($row = $res->fetch_assoc()) {
    print_r($row);
}
echo "</pre>";

// Probar password_verify con FernandoVazquez
$res2 = $db->query("SELECT * FROM usuarios WHERE usuario='FernandoVazquez'");
$user = $res2->fetch_assoc();
if ($user) {
    echo "<h3>Test contraseña 'Vazques123': </h3>";
    echo password_verify('Vazques123', $user['password']) ? "✅ CORRECTA" : "❌ INCORRECTA";
    echo "<br><h3>Test contraseña 'admin123': </h3>";
    echo password_verify('admin123', $user['password']) ? "✅ CORRECTA" : "❌ INCORRECTA";
} else {
    echo "<h3 style='color:red'>❌ Usuario FernandoVazquez NO existe en la BD</h3>";
}

// Probar admin
$res3 = $db->query("SELECT * FROM usuarios WHERE usuario='admin'");
$adm = $res3->fetch_assoc();
if ($adm) {
    echo "<h3>Test admin / 'admin123': </h3>";
    echo password_verify('admin123', $adm['password']) ? "✅ CORRECTA" : "❌ INCORRECTA";
}

$db->close();
