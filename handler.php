<?php
require_once '../config.php';

$action = $_POST['action'] ?? '';

// --- 1. BUSCADOR Y FILTROS ---
if ($action == 'buscar_productos') {
    $query = $_POST['query'] ?? '';
    $cat = intval($_POST['cat'] ?? 0);
    $orden = $_POST['orden'] ?? 'reciente'; // Criterio por defecto

    $sql = "SELECT p.*, l.nombre_fantasia, l.plan_vendedor
            FROM productos p 
            LEFT JOIN locales_puestos l ON p.id_puesto = l.id 
            WHERE 1=1";
    
    $params = [];

    if (!empty($query)) {
        $sql .= " AND (p.nombre LIKE ? OR p.descripcion LIKE ?)";
        $params[] = "%$query%";
        $params[] = "%$query%";
    }

    if ($cat > 0) {
        $sql .= " AND p.id_categoria = ?";
        $params[] = $cat;
    }

    // --- LÓGICA DE ORDENAMIENTO ---
    switch ($orden) {
        case 'precio_bajo':
            $sql .= " ORDER BY p.precio ASC";
            break;
        case 'precio_alto':
            $sql .= " ORDER BY p.precio DESC";
            break;
        case 'reciente':
        default:
            $sql .= " ORDER BY p.id DESC";
            break;
    }

    $sql .= " LIMIT 20";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $prods = $stmt->fetchAll();

    // ... (aquí sigue el mismo foreach que ya tenías para mostrar el HTML)
    if ($prods) {
        // ... (dentro del if ($prods) en handler.php)
    foreach($prods as $p) {
        // 1. Lógica de Rango de Precio (Igual que en index.php)
        // Buscamos si el vendedor tiene plan impulso (20%) o inicial (40%)
        // Nota: Asegúrate que tu SELECT inicial incluya l.plan_vendedor
        $porcentaje = (isset($p['plan_vendedor']) && $p['plan_vendedor'] == 'impulso') ? 0.20 : 0.40;
        $min = $p['precio'] * (1 - $porcentaje);
        $max = $p['precio'] * (1 + $porcentaje);
        
        $formato_min = number_format($min, 0, ',', '.');
        $formato_max = number_format($max, 0, ',', '.');
        $formato_real = number_format($p['precio'], 0, ',', '.');

        $validado = isset($_SESSION['user_validado']) && $_SESSION['user_validado'] == true;
        
        $img = !empty($p['imagen']) ? 'assets/img/productos/'.$p['imagen'] : 'assets/img/prod_default.png';
        
        echo '
        <div class="col-md-4 mb-4 animate__animated animate__fadeIn">
            <div class="card product-card h-100 shadow-sm border-0 rounded-4 overflow-hidden">
                <img src="'.$img.'" class="card-img-top" style="height: 180px; object-fit: cover;" onerror="this.src=\'assets/img/prod_default.png\'">
                <div class="card-body">
                    <small class="text-primary fw-bold text-uppercase" style="font-size: 10px;">'.($p['nombre_fantasia'] ?? 'Feria Pro').'</small>
                    <h6 class="fw-bold mb-1">'.$p['nombre'].'</h6>
                    
                    <div class="precio-container my-3 p-2 bg-light rounded-3 text-center border">';
                        if($validado) {
                            echo '<span class="h5 fw-bold text-primary mb-0">$'.$formato_real.'</span>';
                        } else {
                            echo '<small class="text-muted d-block" style="font-size: 0.7rem; letter-spacing: 1px;">PRECIO ESTIMADO</small>
                                  <span class="fw-bold text-dark">$'.$formato_min.' - $'.$formato_max.'</span>
                                  <div class="mt-1 text-primary" style="font-size: 0.65rem;">
                                     <i class="fas fa-lock me-1"></i> Validáte para ver precio real
                                  </div>';
                        }
                    echo '</div>

                    <div class="d-flex justify-content-between align-items-center">
                        <a href="producto_detalle.php?id='.$p['id'].'" class="btn btn-light btn-sm rounded-circle border">
                            <i class="fas fa-eye"></i>
                        </a>
                        <button onclick="validarAntesDeAgregar('.$p['id'].', \''.addslashes($p['nombre']).'\')" class="btn btn-primary btn-sm rounded-pill px-3 shadow-sm fw-bold">
                            <i class="fas fa-plus me-1"></i> AGREGAR
                        </button>
                    </div>
                </div>
            </div>
        </div>';
    }
    } else {
        echo '<div class="col-12 text-center py-5"><p class="text-muted small">No se encontraron productos.</p></div>';
    }
    exit;
}

// --- 2. AGREGAR AL CARRITO (ESTRUCTURA BOLSÓN) ---
if ($action == 'agregar_carrito') {
    $id_prod = intval($_POST['id']);
    
    // Necesitamos el ID del puesto para organizar el bolsón
    $stmt = $pdo->prepare("SELECT id, id_puesto FROM productos WHERE id = ?");
    $stmt->execute([$id_prod]);
    $prod = $stmt->fetch();

    if ($prod) {
        $id_puesto = $prod['id_puesto'];

        // Estructura: $_SESSION['bolson'][ID_PUESTO][ID_PRODUCTO] = CANTIDAD
        if (!isset($_SESSION['bolson'])) $_SESSION['bolson'] = [];
        if (!isset($_SESSION['bolson'][$id_puesto])) $_SESSION['bolson'][$id_puesto] = [];

        if (isset($_SESSION['bolson'][$id_puesto][$id_prod])) {
            $_SESSION['bolson'][$id_puesto][$id_prod]++;
        } else {
            $_SESSION['bolson'][$id_puesto][$id_prod] = 1;
        }

        // También mantenemos 'carrito' por si tienes otros scripts que lo usen
        $_SESSION['carrito'][$id_prod] = ($_SESSION['carrito'][$id_prod] ?? 0) + 1;

        echo json_encode([
            'status' => 'success', 
            'count' => count($_SESSION['bolson'], COUNT_RECURSIVE) - count($_SESSION['bolson']) 
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Producto no encontrado']);
    }
    exit;
}

if ($action == 'check_notificaciones') {
    $uid = $_SESSION['user_id'];
    $stmt = $pdo->prepare("SELECT id FROM locales_puestos WHERE usuario_id = ?");
    $stmt->execute([$uid]);
    $p = $stmt->fetch();
    
    if($p) {
        $pid = $p['id'];
        $count = $pdo->query("SELECT COUNT(*) FROM pedidos WHERE id_puesto = $pid AND estado = 'pendiente'")->fetchColumn();
        echo json_encode(['count' => $count]);
    }
    exit;
}