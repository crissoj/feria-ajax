<?php
require_once '../config.php';
header('Content-Type: application/json');

$esta_validado = false;

// 1. Check por variable de sesión directa
if (isset($_SESSION['user_validado']) && $_SESSION['user_validado'] == true) {
    $esta_validado = true;
} else {
    // 2. Check por Base de Datos (por si el Webhook actualizó la DB pero no la sesión del usuario)
    $sid = session_id();
    $stmt = $pdo->prepare("SELECT id, nombre, telefono FROM usuarios WHERE ultima_sesion = ? AND validado = 1 LIMIT 1");
    $stmt->execute([$sid]);
    $user = $stmt->fetch();

    if ($user) {
        // Si lo encontramos en la DB, "logueamos" la sesión ahora mismo
        $_SESSION['user_validado'] = true;
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_nombre'] = $user['nombre'];
        $esta_validado = true;
    }
}

echo json_encode(['validado' => $esta_validado]);