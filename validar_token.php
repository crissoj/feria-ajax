<?php
require_once '../auth_check.php';
permitirSolo(['local']);

$id_ped = intval($_POST['id_pedido']);
$token = limpiar($_POST['token']);

$stmt = $pdo->prepare("SELECT * FROM pedidos WHERE id = ? AND token_seguridad = ? AND estado = 'pendiente'");
$stmt->execute([$id_ped, $token]);

if($stmt->fetch()) {
    $pdo->prepare("UPDATE pedidos SET estado = 'entregado' WHERE id = ?")->execute([$id_ped]);
    
    // El trigger de la DB se encarga de los puntos automáticamente.
    echo json_encode(['status' => 'success', 'message' => 'Venta validada y puntos sumados al cliente.']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Token incorrecto o pedido ya procesado.']);
}