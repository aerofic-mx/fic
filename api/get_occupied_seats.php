<?php
require_once 'db.php';

$numero_vuelo = $_GET['numero_vuelo'] ?? '';
$fecha_salida = $_GET['fecha_salida'] ?? '';

if (!$numero_vuelo || !$fecha_salida) {
    echo json_encode(["status" => "error", "message" => "Faltan datos"]);
    exit;
}

try {
    // Buscar asientos ocupados en la tabla 'asientos_reservados', uniendo con 'vuelos' para coincidir fecha y número
    $sql = "SELECT ar.numero_asiento 
            FROM asientos_reservados ar
            JOIN vuelos v ON ar.id_vuelo = v.id
            WHERE v.numero_vuelo = ? AND v.hora_salida = ?";
            
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$numero_vuelo, $fecha_salida]);
    $ocupados = $stmt->fetchAll(PDO::FETCH_COLUMN); // Retorno d array simple: ["1A", "2B"]

    echo json_encode([
        "status" => "success",
        "ocupados" => $ocupados
    ]);

} catch (Exception $e) {
    // Si fallaevolvemos array vacío
    echo json_encode(["status" => "success", "ocupados" => []]);
}
?>