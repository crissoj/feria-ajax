<?php
require_once '../config.php';
if(isset($_POST['nombre'])){
    $_SESSION['temp_nombre'] = $_POST['nombre'];
    echo "ok";
}