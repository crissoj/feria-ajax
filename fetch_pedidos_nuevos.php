<?php
require_once '../config.php';
$uid = $_SESSION['user_id'];
$ultimo = intval($_GET['ultimo_id']);

$stmt = $pdo->prepare("SELECT COUNT(*) FROM pedidos p 
                       JOIN locales_puestos l ON p.id_puesto = l.id 
                       WHERE l.usuario_id = ? AND p.id > ? AND p.estado = 'pendiente'");
$stmt->execute([$uid, $ultimo]);

echo json_encode(['count' => $stmt->fetchColumn()]);