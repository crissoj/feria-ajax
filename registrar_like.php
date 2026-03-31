<?php
require_once '../config.php';
$pid = intval($_POST['producto_id']);

$pdo->prepare("UPDATE productos SET likes = likes + 1 WHERE id = ?")->execute([$pid]);
$res = $pdo->prepare("SELECT likes FROM productos WHERE id = ?");
$res->execute([$pid]);

echo json_encode(['likes' => $res->fetchColumn()]);