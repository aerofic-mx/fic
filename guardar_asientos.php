<?php
// guardar_asientos.php
require_once 'src/Controladores/ReservaController.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

// Validar CSRF
if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    die("Error de seguridad.");
}

$reservaId = $_POST['reserva_id'];
$vueloId = $_POST['vuelo_id'];
$asientos = $_POST['asientos']; // Array [pax_id => '1A', ...]

$controller = new ReservaController();
$resultado = $controller->guardarSeleccionAsientos($reservaId, $vueloId, $asientos);

if ($resultado['success']) {
    header("Location: pago.php");
    exit;
} else {
    // Si falla (ej. alguien ganó el asiento), volvemos con error
    $error = urlencode($resultado['message']);
    header("Location: asientos.php?error=$error");
    exit;
}
?>