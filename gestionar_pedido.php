<?php
require_once '../config.php';

$id = intval($_POST['id']);
$action = $_POST['action'];

if($action == 'entregar') {
    $stmt = $pdo->prepare("UPDATE pedidos SET estado = 'entregado', fecha_entrega = NOW() WHERE id = ?");
    if($stmt->execute([$id])) {
        echo json_encode(['status' => 'success']);
    }
}