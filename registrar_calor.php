<?php
require_once '../config.php';

// Este archivo registra las coordenadas exactas donde el usuario hace clic 
// o donde se encuentra al momento de navegar (si dio permiso de GPS).
// Sirve para que el Admin vea "zonas calientes" de la feria física.

$lat = $_POST['lat'];
$lng = $_POST['lng'];
$user_id = $_SESSION['user_id'] ?? 0;
$ip = $_SERVER['REMOTE_ADDR'];
$pagina_actual = limpiar($_POST['url']);

if($lat && $lng) {
    $stmt = $pdo->prepare("INSERT INTO mapa_calor_logs (usuario_id, lat, lng, ip, pagina) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$user_id, $lat, $lng, $ip, $pagina_actual]);
    
    echo json_encode(['status' => 'heat_recorded', 'msg' => 'Punto de calor guardado']);
} else {
    echo json_encode(['status' => 'error', 'msg' => 'Coordenadas incompletas']);
}