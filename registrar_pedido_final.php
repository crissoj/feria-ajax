<?php
// ajax/registrar_pedido_final.php
require_once '../config.php';

// Forzamos que la respuesta sea JSON
header('Content-Type: application/json');

// Limpiamos cualquier salida previa (espacios en blanco, errores previos)
ob_clean(); 

try {
    // 1. Validaciones de Seguridad
    if (!isset($_SESSION['user_id']) || !isset($_POST['id_puesto'])) {
        throw new Exception("Sesión expirada o datos incompletos. Por favor, reingresá.");
    }

    $id_usuario  = $_SESSION['user_id'];
    $id_puesto   = intval($_POST['id_puesto']);
    $total_final = floatval($_POST['total']);
    $nombre_cli  = $_POST['nombre_cliente'] ?? 'Cliente';

    // 2. Generar Token de 6 caracteres
    $token = strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));

    $pdo->beginTransaction();

    // 3. Actualizar nombre del usuario por si hubo cambios
    $stmt_u = $pdo->prepare("UPDATE usuarios SET nombre = ? WHERE id = ?");
    $stmt_u->execute([$nombre_cli, $id_usuario]);

    // 4. Insertar Pedido Principal
    $stmt = $pdo->prepare("INSERT INTO pedidos (usuario_id, id_puesto, total, token, estado, fecha) 
                           VALUES (?, ?, ?, ?, 'pendiente', NOW())");
    $stmt->execute([$id_usuario, $id_puesto, $total_final, $token]);
    $id_pedido = $pdo->lastInsertId();

    // 5. Insertar Detalle del Pedido
    if (isset($_SESSION['bolson'][$id_puesto])) {
        $stmt_det = $pdo->prepare("INSERT INTO pedido_detalle (id_pedido, id_producto, cantidad, precio_unitario) 
                                   VALUES (?, ?, ?, ?)");
        
        foreach ($_SESSION['bolson'][$id_puesto] as $id_prod => $cantidad) {
            // Buscamos precio histórico
            $stmt_p = $pdo->prepare("SELECT precio FROM productos WHERE id = ?");
            $stmt_p->execute([$id_prod]);
            $precio_u = $stmt_p->fetchColumn();

            if ($precio_u !== false) {
                $stmt_det->execute([$id_pedido, $id_prod, $cantidad, $precio_u]);
            }
        }
        
        // 6. Limpiar este puesto del bolsón
        unset($_SESSION['bolson'][$id_puesto]);
    }

    $pdo->commit();

    echo json_encode([
        'status' => 'success',
        'token'  => $token,
        'msg'    => 'Pedido registrado'
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    
    echo json_encode([
        'status' => 'error',
        'msg'    => $e->getMessage()
    ]);
}
exit;