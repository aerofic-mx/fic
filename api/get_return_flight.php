<?php

require_once 'db.php';
require_once '../src/Helpers/FlightGenerator.php';

header("Content-Type: application/json; charset=UTF-8");

$origen_id = $_GET['origen_id'] ?? '';
$destino_id = $_GET['destino_id'] ?? '';
$fecha = $_GET['fecha'] ?? ''; 
$clase = $_GET['clase'] ?? 'Turista';

if (!$origen_id || !$destino_id || !$fecha) {
    echo json_encode(["status" => "error", "message" => "Faltan datos"]);
    exit;
}

try {
    $vuelos = FlightGenerator::generarVuelos($origen_id, $destino_id, $fecha, $clase, $pdo);

    if (!empty($vuelos)) {
        // Seleccionamos el primer vuelo disponible de la lista generada
        $vueloSeleccionado = $vuelos[0];

        echo json_encode([
            "status" => "success",
            "data" => $vueloSeleccionado
        ]);
    } else {
        echo json_encode(["status" => "error", "message" => "No hay vuelos"]);
    }

} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>