<?php
require_once '../auth_check.php';

$local_id = intval($_POST['local_id']);
$user_id = $_SESSION['user_id'];

$check = $pdo->prepare("SELECT id FROM seguidores WHERE usuario_id = ? AND local_id = ?");
$check->execute([$user_id, $local_id]);
$seguimiento = $check->fetch();

if($seguimiento) {
    $pdo->prepare("DELETE FROM seguidores WHERE id = ?")->execute([$seguimiento['id']]);
    $status = 'unfollowed';
} else {
    $pdo->prepare("INSERT INTO seguidores (usuario_id, local_id) VALUES (?, ?)")->execute([$user_id, $local_id]);
    
    // Inyectamos al feed social
    $pdo->prepare("INSERT INTO social_feed (tipo_accion, usuario_id, referencia_id) VALUES ('nuevo_seguidor', ?, ?)")
        ->execute([$user_id, $local_id]);
        
    $status = 'followed';
}

$nuevo_total = $pdo->prepare("SELECT COUNT(*) FROM seguidores WHERE local_id = ?");
$nuevo_total->execute([$local_id]);
echo json_encode(['status' => $status, 'nuevo_total' => $nuevo_total->fetchColumn()]);