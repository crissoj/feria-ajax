<?php
require_once '../auth_check.php';
$pdo->prepare("UPDATE locales_puestos SET completado_onboarding = 1 WHERE usuario_id = ?")
    ->execute([$_SESSION['user_id']]);
echo json_encode(['status' => 'ready']);