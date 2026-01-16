<?php

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

require_once '../src/Controladores/FlightController.php';

// Validar método HTTP
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(["error" => "Método no permitido. Usa GET."]);
    exit;
}

// Obtener parámetros
$origen = $_GET['origen_id'] ?? null;
$destino = $_GET['destino_id'] ?? null;
$fecha = $_GET['fecha'] ?? date('Y-m-d');
$pasajeros = $_GET['pasajeros'] ?? 1;

if (!$origen || !$destino) {
    echo json_encode(["error" => "Faltan parámetros (origen_id, destino_id)."]);
    exit;
}

try {
    $controller = new FlightController();
    $vuelos = $controller->findFlights($origen, $destino, $fecha, $pasajeros);
    
    // JSON estándar
    echo json_encode([
        "status" => "success",
        "data" => $vuelos,
        "meta" => [
            "count" => count($vuelos),
            "timestamp" => time()
        ]
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
}
?>