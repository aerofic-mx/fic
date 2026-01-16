<?php
require_once 'db.php';

$origen_code = $_GET['origen'] ?? '';
$destino_code = $_GET['destino'] ?? '';

if (!$origen_code || !$destino_code) {
    echo json_encode(["status" => "error", "message" => "Faltan códigos IATA"]);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT codigo_iata, tua FROM aeropuertos WHERE codigo_iata IN (?, ?)");
    $stmt->execute([$origen_code, $destino_code]);
    $tuas = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    echo json_encode([
        "status" => "success",
        "tua_origen" => floatval($tuas[$origen_code] ?? 0),
        "tua_destino" => floatval($tuas[$destino_code] ?? 0)
    ]);

} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>