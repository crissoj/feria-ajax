<?php
session_start();
header('Content-Type: application/json');
require_once '../config.php';

// 1. Limpieza de entrada
$action = $_POST['action'] ?? '';
$id_prod = intval($_POST['id_prod'] ?? 0);

if ($action === 'vaciar') {
    $_SESSION['bolson'] = [];
    echo json_encode(['status' => 'success']);
    exit;
}

if ($action === 'agregar' && $id_prod > 0) {
    // 2. Buscamos el producto para saber a qué puesto pertenece
    $stmt = $pdo->prepare("SELECT id, id_puesto, nombre, precio FROM productos WHERE id = ?");
    $stmt->execute([$id_prod]);
    $producto = $stmt->fetch();

    if (!$producto) {
        echo json_encode(['status' => 'error', 'message' => 'Producto no encontrado']);
        exit;
    }

    $id_puesto = $producto['id_puesto'];

    // 3. ESTRUCTURA CRÍTICA: Validar que no haya productos de OTRO puesto
    if (!empty($_SESSION['bolson'])) {
        $puestos_en_bolsa = array_keys($_SESSION['bolson']);
        $puesto_actual = $puestos_en_bolsa[0]; // Tomamos el primer (y único) puesto permitido

        if ($puesto_actual != $id_puesto) {
            // Buscamos el nombre del puesto actual para el mensaje de error
            $stmt_p = $pdo->prepare("SELECT nombre_fantasia FROM locales_puestos WHERE id = ?");
            $stmt_p->execute([$puesto_actual]);
            $nombre_p = $stmt_p->fetchColumn();

            echo json_encode([
                'status' => 'error',
                'message' => 'puesto_diferente',
                'puesto_actual' => $nombre_p
            ]);
            exit;
        }
    }

    // 4. GUARDADO MULTINIVEL (Igual que lo que pide tu confirmar_trato.php)
    // Estructura: $_SESSION['bolson'][ID_PUESTO][ID_PRODUCTO] = CANTIDAD
    if (!isset($_SESSION['bolson'][$id_puesto])) {
        $_SESSION['bolson'][$id_puesto] = [];
    }

    if (isset($_SESSION['bolson'][$id_puesto][$id_prod])) {
        $_SESSION['bolson'][$id_puesto][$id_prod]++;
    } else {
        $_SESSION['bolson'][$id_puesto][$id_prod] = 1;
    }

    echo json_encode(['status' => 'success']);
    exit;
}

echo json_encode(['status' => 'error', 'message' => 'Acción inválida']);