<?php
require_once '../config.php';

$feed = $pdo->query("SELECT f.*, u.nombre as usuario, l.nombre_fantasia as local_nombre 
                     FROM social_feed f 
                     LEFT JOIN usuarios u ON f.usuario_id = u.id 
                     LEFT JOIN locales_puestos l ON f.referencia_id = l.id 
                     ORDER BY f.fecha DESC LIMIT 15")->fetchAll();

foreach($feed as $ev): 
    $icon = "fa-info-circle"; $color = "text-primary"; $txt = $ev['texto_personalizado'];

    switch($ev['tipo_accion']) {
        case 'compra': $icon = "fa-shopping-bag"; $color = "text-success"; $txt = "<b>{$ev['usuario']}</b> compró en la feria."; break;
        case 'nuevo_producto': $icon = "fa-fire"; $color = "text-orange"; $txt = "<b>{$ev['local_nombre']}</b> subió una oferta."; break;
        case 'anuncio_admin': $icon = "fa-bullhorn"; $color = "text-danger"; break;
        case 'nuevo_seguidor': $icon = "fa-user-plus"; $color = "text-info"; $txt = "Un cliente ahora sigue a <b>{$ev['local_nombre']}</b>"; break;
    }
?>
    <div class="d-flex align-items-center mb-3 animate__animated animate__fadeInRight">
        <div class="me-3 p-2 rounded-circle bg-light border"><i class="fas <?= $icon ?> <?= $color ?>"></i></div>
        <div>
            <p class="mb-0 small line-height-sm"><?= $txt ?></p>
            <small class="text-muted x-small"><?= tiempo_hace($ev['fecha']) ?></small>
        </div>
    </div>
<?php endforeach;
