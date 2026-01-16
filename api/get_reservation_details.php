<?php

require_once 'db.php';
header("Content-Type: application/json; charset=UTF-8");

$input = json_decode(file_get_contents("php://input"), true);
$codigo = $input['codigo_reserva'] ?? '';
$userIdApp = $input['user_id'] ?? 0;

if (!$codigo || !$userIdApp) {
    echo json_encode(["status" => "error", "message" => "Faltan datos."]);
    exit;
}

try {
    // Validar Reserva y Usuario
    $stmt = $pdo->prepare("SELECT * FROM reservas WHERE codigo_reserva = ?");
    $stmt->execute([$codigo]);
    $reserva = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$reserva || $reserva['id_usuario'] != $userIdApp) {
        echo json_encode(["status" => "error", "message" => "Reserva no encontrada o acceso denegado."]);
        exit;
    }

    function obtenerDatosVuelo($pdo, $idVuelo, $idReserva) {
        if (!$idVuelo) return null;

        // Ahora hacemos JOIN con aeropuertos para sacar IATA y Ciudad
        $sql = "SELECT v.*, a.modelo as modelo_avion,
                air1.codigo_iata as origen_iata, air1.ciudad as origen_ciudad,
                air2.codigo_iata as destino_iata, air2.ciudad as destino_ciudad
                FROM vuelos v 
                JOIN aviones a ON v.id_avion = a.id 
                JOIN aeropuertos air1 ON v.aeropuerto_origen_id = air1.id
                JOIN aeropuertos air2 ON v.aeropuerto_destino_id = air2.id
                WHERE v.id = ?";
        
        $stmtV = $pdo->prepare($sql);
        $stmtV->execute([$idVuelo]);
        $vuelo = $stmtV->fetch(PDO::FETCH_ASSOC);
        $stmtPax = $pdo->prepare("SELECT id, nombre, apellido FROM pasajeros WHERE id_reserva = ?");
        $stmtPax->execute([$idReserva]);
        $pasajerosDB = $stmtPax->fetchAll(PDO::FETCH_ASSOC);

        $listaPasajeros = [];
        foreach ($pasajerosDB as $p) {
            $stmtSeat = $pdo->prepare("SELECT numero_asiento FROM asientos_reservados WHERE id_reserva = ? AND id_pasajero = ? AND id_vuelo = ?");
            $stmtSeat->execute([$idReserva, $p['id'], $idVuelo]);
            $asiento = $stmtSeat->fetchColumn();
            $listaPasajeros[] = ['id_pax' => $p['id'], 'nombre' => $p['nombre'], 'apellido' => $p['apellido'], 'asiento_actual' => $asiento ?: ""];
        }

        $stmtOc = $pdo->prepare("SELECT numero_asiento FROM asientos_reservados WHERE id_vuelo = ? AND id_reserva != ?");
        $stmtOc->execute([$idVuelo, $idReserva]);
        $ocupados = $stmtOc->fetchAll(PDO::FETCH_COLUMN);

        return [
            "id_vuelo" => $idVuelo,
            "numero_vuelo" => $vuelo['numero_vuelo'],
            "modelo_avion" => $vuelo['modelo_avion'],
            "origen_iata" => $vuelo['origen_iata'],
            "origen_ciudad" => $vuelo['origen_ciudad'],
            "destino_iata" => $vuelo['destino_iata'],
            "destino_ciudad" => $vuelo['destino_ciudad'],
            "hora_salida" => $vuelo['hora_salida'],
            "pasajeros" => $listaPasajeros,
            "ocupados_otros" => $ocupados
        ];
    }

    $dataIda = obtenerDatosVuelo($pdo, $reserva['id_vuelo_ida'], $reserva['id']);
    $dataVuelta = $reserva['id_vuelo_regreso'] ? obtenerDatosVuelo($pdo, $reserva['id_vuelo_regreso'], $reserva['id']) : null;

    echo json_encode([
        "status" => "success",
        "data" => [
            "id_reserva" => $reserva['id'],
            "codigo_reserva" => $reserva['codigo_reserva'],
            "estado" => $reserva['estado'],
            "clase" => ucfirst($reserva['clase']),
            "total_pasajeros" => $reserva['total_pasajeros'],
            "tipo_viaje" => $dataVuelta ? "redondo" : "sencillo",
            "tramo_ida" => $dataIda,
            "tramo_vuelta" => $dataVuelta
        ]
    ]);

} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>