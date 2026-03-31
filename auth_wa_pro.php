<?php
require_once '../config.php';

$action = $_POST['action'];

if($action == 'send_otp') {
    $_SESSION['auth_temp'] = [
        'name'  => limpiar($_POST['name']),
        'phone' => limpiar($_POST['phone']),
        'otp'   => $_POST['otp']
    ];
    echo json_encode(['status' => 'waiting']);
}

if($action == 'verify_otp') {
    if($_POST['code'] == $_SESSION['auth_temp']['otp']) {
        $data = $_SESSION['auth_temp'];
        
        // Buscamos si ya existe
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE telefono = ?");
        $stmt->execute([$data['phone']]);
        $user = $stmt->fetch();

        if(!$user) {
            // Creamos usuario con su nombre real
            $stmt_ins = $pdo->prepare("INSERT INTO usuarios (nombre, telefono, rol, email, password) VALUES (?, ?, 'cliente', ?, 'WA_AUTH')");
            $stmt_ins->execute([$data['name'], $data['phone'], $data['phone']."@feriapro.app"]);
            $uid = $pdo->lastInsertId();
        } else {
            $uid = $user['id'];
            // Actualizamos el nombre por si cambió
            $pdo->prepare("UPDATE usuarios SET nombre = ? WHERE id = ?")->execute([$data['name'], $uid]);
        }

        $_SESSION['user_id'] = $uid;
        $_SESSION['nombre']  = $data['name'];
        $_SESSION['rol']     = 'cliente';
        
        unset($_SESSION['auth_temp']);
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false]);
    }
}