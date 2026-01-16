<?php
// buscar.php
require_once 'src/Controladores/FlightController.php';

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

// 1. Validar CSRF
if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    die("Error de seguridad: Token inválido.");
}

// 2. Obtener datos básicos
$origenId = $_POST['origen_id'];
$destinoId = $_POST['destino_id'];
$fechaSalida = $_POST['fecha_salida'];
$fechaRegreso = !empty($_POST['fecha_regreso']) ? $_POST['fecha_regreso'] : null;
$pasajerosTotal = (int)$_POST['pasajeros'];
$clase = $_POST['clase'];

// --- CORRECCIÓN 1: CAPTURAR EL DESGLOSE ---
// Si no se envían, asumimos 1 adulto y 0 lo demás
$adultos = isset($_POST['adultos']) ? (int)$_POST['adultos'] : 1;
$ninos   = isset($_POST['ninos'])   ? (int)$_POST['ninos']   : 0;
$bebes   = isset($_POST['bebes'])   ? (int)$_POST['bebes']   : 0;
// ------------------------------------------

// 3. Generar Vuelos de IDA
$controller = new FlightController();
$vuelosIda = $controller->findFlights($origenId, $destinoId, $fechaSalida, $pasajerosTotal);

// 4. Generar Vuelos de VUELTA (Lógica necesaria para que funcione el redondo)
$vuelosVuelta = [];
if ($fechaRegreso) {
    // Buscamos al revés: Destino -> Origen
    $vuelosVuelta = $controller->findFlights($destinoId, $origenId, $fechaRegreso, $pasajerosTotal);
}

// 5. Guardar en Sesión
$_SESSION['busqueda_actual'] = [
    'criterios' => [
        'origen_id' => $origenId,
        'destino_id' => $destinoId,
        'fecha_salida' => $fechaSalida,
        'fecha_regreso' => $fechaRegreso,
        'pasajeros' => $pasajerosTotal,
        
        // --- CORRECCIÓN 2: GUARDARLOS EN LA SESIÓN ---
        'adultos' => $adultos,
        'ninos' => $ninos,
        'bebes' => $bebes,
        // ---------------------------------------------
        
        'clase' => $clase,
        'tipo_vuelo' => $fechaRegreso ? 'redondo' : 'sencillo'
    ],
    'resultados_ida' => $vuelosIda,
    
    // IMPORTANTE: Usamos 'resultados_vuelta' porque así lo llamamos en pasajeros.php
    'resultados_vuelta' => $vuelosVuelta 
];

// 6. Redirigir
header("Location: resultados.php");
exit;
?>