<?php
require_once '../config.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Sesión no iniciada']);
    exit;
}

$uid = $_SESSION['user_id'];
$puesto_id = $_POST['puesto_id'];
$items = json_decode($_POST['items'], true);
$total = $_POST['total'];

// 1. Generar Token único de 6 caracteres
$token = strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 6));

try {
    $pdo->beginTransaction();

    // 2. Insertar Pedido Principal
    $sql_ped = "INSERT INTO pedidos (usuario_id, id_puesto, total, token, estado, fecha) 
                VALUES (?, ?, ?, ?, 'pendiente', NOW())";
    $stmt = $pdo->prepare($sql_ped);
    $stmt->execute([$uid, $puesto_id, $total, $token]);
    $id_pedido = $pdo->lastInsertId();

    // 3. Insertar Detalle de Productos
    // Nota: Asegúrate que tu tabla se llame 'pedido_items' o 'pedido_detalle'
    $sql_det = "INSERT INTO pedido_items (pedido_id, producto_id, cantidad, precio_unitario) 
                VALUES (?, ?, ?, ?)";
    $stmt_det = $pdo->prepare($sql_det);

    foreach ($items as $item) {
        $stmt_det->execute([$id_pedido, $item['id'], $item['cantidad'], $item['precio']]);
        
        // OPCIONAL: Descontar stock aquí si tienes esa columna
        $pdo->prepare("UPDATE productos SET stock = stock - ? WHERE id = ?")
            ->execute([$item['cantidad'], $item['id']]);
    }

    $pdo->commit();
    echo json_encode(['status' => 'success', 'token' => $token]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}