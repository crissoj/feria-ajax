<?php
require_once '../config.php';
if(!isset($_SESSION['user_id'])) exit();

$uid = $_SESSION['user_id'];
$count = $pdo->prepare("SELECT COUNT(*) FROM mensajes WHERE destinatario_id = ? AND leido = 0");
$count->execute([$uid]);

echo json_encode(['nuevos' => $count->fetchColumn()]);