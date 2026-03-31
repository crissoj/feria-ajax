<?php
require_once '../config.php';

$tipo = limpiar($_POST['tipo']); // 'producto', 'local', 'pagina'
$id_item = intval($_POST['id_item']);
$user_id = $_SESSION['user_id'] ?? NULL;
$ip = $_SERVER['REMOTE_ADDR'];

// Registro para el mapa de calor y auditoría
$stmt = $pdo->prepare("INSERT INTO visitas_log (usuario_id, tipo_item, item_id, ip) VALUES (?, ?, ?, ?)");
$stmt->execute([$user_id, $tipo, $id_item, $ip]);

// Actualización de contadores rápidos
if($tipo == 'producto') {
    $pdo->prepare("UPDATE productos SET vistas = vistas + 1 WHERE id = ?")->execute([$id_item]);
} elseif($tipo == 'local') {
    $pdo->prepare("UPDATE locales_puestos SET vistas_totales = vistas_totales + 1 WHERE id = ?")->execute([$id_item]);
}

echo json_encode(['status' => 'tracked']);