<?php
// api/update_seats.php
require_once 'db.php';
header("Content-Type: application/json; charset=UTF-8");

$input = json_decode(file_get_contents("php://input"), true);

// Estructura esperada:
// {
//    "id_reserva": 1,
//    "cambios": [
//        { "id_vuelo": 10, "id_pax": 5, "asiento": "1A" },
//        { "id_vuelo": 11, "id_pax": 5, "asiento": "5C" }
//    ]
// }

if (!isset($input['id_reserva']) || !isset($input['cambios'])) {
    echo json_encode(["status" => "error", "message" => "Datos incompletos"]);
    exit;
}

$idReserva = $input['id_reserva'];
$listaCambios = $input['cambios'];

try {
    $pdo->beginTransaction();

    foreach ($listaCambios as $cambio) {
        $idVuelo = $cambio['id_vuelo'];
        $idPax = $cambio['id_pax'];
        $nuevoAsiento = $cambio['asiento'];

        // Verifica disponibilidad (Excluyendo mi propia reserva, osea la que se usa)
        $sqlCheck = "SELECT id FROM asientos_reservados WHERE id_vuelo = ? AND numero_asiento = ? AND id_reserva != ?";
        $stmtCheck = $pdo->prepare($sqlCheck);
        $stmtCheck->execute([$idVuelo, $nuevoAsiento, $idReserva]);
        
        if ($stmtCheck->rowCount() > 0) {
            throw new Exception("El asiento $nuevoAsiento en el vuelo ID $idVuelo ya está ocupado.");
        }

        // Borrando asiento anterior de este pasajero en este vuelo
        $sqlDel = "DELETE FROM asientos_reservados WHERE id_reserva = ? AND id_pasajero = ? AND id_vuelo = ?";
        $stmtDel = $pdo->prepare($sqlDel);
        $stmtDel->execute([$idReserva, $idPax, $idVuelo]);

        // Inserta nuevo asiento
        if (!empty($nuevoAsiento)) {
            $sqlIns = "INSERT INTO asientos_reservados (id_reserva, id_vuelo, id_pasajero, numero_asiento) VALUES (?, ?, ?, ?)";
            $stmtIns = $pdo->prepare($sqlIns);
            $stmtIns->execute([$idReserva, $idVuelo, $idPax, $nuevoAsiento]);
        }
    }

    $pdo->commit();
    echo json_encode(["status" => "success", "message" => "Asientos actualizados correctamente"]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>