<?php
session_start();
error_reporting(0);
ob_start();
require_once '../config.php';
header('Content-Type: application/json');

// 1. Validar si hay algo en la bolsa
if (!isset($_SESSION['bolson']) || empty($_SESSION['bolson'])) {
    ob_clean();
    echo json_encode(['empty' => true]);
    exit;
}

// 2. Extraer el ID del puesto y sus productos
// Estructura esperada: $_SESSION['bolson'][ID_PUESTO] = [ID_PROD => CANTIDAD]
$id_puesto = key($_SESSION['bolson']); 
$productos_en_bolson = $_SESSION['bolson'][$id_puesto];

if (empty($productos_en_bolson)) {
    ob_clean();
    echo json_encode(['empty' => true]);
    exit;
}

// 3. Consultar datos frescos de la DB
$ids_productos = array_keys($productos_en_bolson);
$in = str_repeat('?,', count($ids_productos) - 1) . '?';

// Traemos productos y el nombre del puesto en una sola consulta
$sql = "SELECT p.id, p.nombre, p.precio, lp.nombre_fantasia 
        FROM productos p 
        JOIN locales_puestos lp ON p.id_puesto = lp.id 
        WHERE p.id IN ($in)";

$stmt = $pdo->prepare($sql);
$stmt->execute($ids_productos);
$items_db = $stmt->fetchAll();

$html = "";
$total_items_count = 0;
$nombre_puesto = "Mi Pedido";

foreach ($items_db as $it) {
    $nombre_puesto = $it['nombre_fantasia'];
    $cant = $productos_en_bolson[$it['id']];
    $subtotal = $it['precio'] * $cant;
    $total_items_count += $cant;

    $html .= "
    <div class='d-flex justify-content-between align-items-center mb-2 animate__animated animate__fadeIn'>
        <div style='line-height:1'>
            <span class='fw-bold text-primary'>{$cant}x</span> 
            <small class='text-dark'>" . htmlspecialchars($it['nombre']) . "</small>
        </div>
        <span class='small fw-bold'>$" . number_format($subtotal, 0, ',', '.') . "</span>
    </div>";
}

// 4. Lógica de Descuento (Misma que en confirmar_trato.php)
$desc_activo = ($total_items_count >= 3);
$faltan = 3 - $total_items_count;
$porcentaje = min(($total_items_count / 3) * 100, 100);

$header = "
<div class='mb-2 border-bottom pb-2 d-flex justify-content-between align-items-center'>
    <span class='fw-bold small'><i class='fas fa-store me-1 text-primary'></i>" . htmlspecialchars($nombre_puesto) . "</span>
    <button class='btn btn-link btn-sm text-danger p-0' onclick='vaciarBolsa()'><i class='fas fa-trash-alt'></i></button>
</div>";

$footer_html = "
<div class='mt-3 pt-2 border-top'>
    <div class='progress' style='height: 6px; border-radius: 10px; background: #eee;'>
        <div class='progress-bar' style='width: $porcentaje%; background: " . ($desc_activo ? '#22c55e' : '#6366f1') . "; transition: 0.5s;'></div>
    </div>
    <p class='text-center mt-1 mb-0' style='font-size:0.65rem; color: " . ($desc_activo ? '#22c55e' : '#666') . ";'>
        " . ($faltan > 0 ? "¡Sumá $faltan más para el 10% OFF!" : "<b>¡10% OFF ACTIVADO!</b>") . "
    </p>
</div>";

ob_clean();
echo json_encode([
    'empty' => false,
    'html' => $header . $html . $footer_html,
    'count' => $total_items_count,
    'desc_activo' => $desc_activo
]);