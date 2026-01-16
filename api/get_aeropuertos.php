<?php
require_once 'db.php';

try {
    $stmt = $pdo->query("SELECT id, codigo_iata, nombre, ciudad FROM aeropuertos ORDER BY ciudad ASC");
    $aeropuertos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "status" => "success",
        "data" => $aeropuertos
    ]);

} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>