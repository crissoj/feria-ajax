<?php
require_once '../config.php';

// Este es el sensor más importante para el feriante. 
// Registra clics en "WhatsApp", "Instagram" o "Llamar".
// Diferencia una "vista" de una "intención de compra real".

$tipo_click = limpiar($_POST['canal']); // 'whatsapp', 'instagram', 'telefono'
$local_id = intval($_POST['local_id']);
$user_id = $_SESSION['user_id'] ?? 0;

if($local_id > 0) {
    $stmt = $pdo->prepare("INSERT INTO interacciones_locales (local_id, usuario_id, canal, fecha) VALUES (?, ?, ?, CURRENT_TIMESTAMP)");
    $stmt->execute([$local_id, $user_id, $tipo_click]);
    
    // Opcional: Notificar al feriante en tiempo real que alguien clickeó su WA
    // (Se vería en su dashboard_stats.php)
    
    echo json_encode(['status' => 'interaction_logged', 'canal' => $tipo_click]);
} else {
    echo json_encode(['status' => 'error']);
}