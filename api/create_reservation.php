<?php
require_once 'db.php';
header("Content-Type: application/json; charset=UTF-8");

$input = file_get_contents("php://input");
$data = json_decode($input, true);

if (!$data) {
    echo json_encode(["status" => "error", "message" => "No JSON"]);
    exit;
}

try {
    $pdo->beginTransaction();
    function getAeropuertoId($iata, $pdo) {
        $stmt = $pdo->prepare("SELECT id FROM aeropuertos WHERE codigo_iata = ?");
        $stmt->execute([$iata]);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$res) throw new Exception("Aeropuerto $iata no encontrado");
        return $res['id'];
    }

    function getAvionId($modelo, $pdo) {
        $stmt = $pdo->prepare("SELECT id FROM aviones WHERE modelo = ? LIMIT 1");
        $stmt->execute([$modelo]);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$res) return 1; 
        return $res['id'];
    }

    function registrarVuelo($vueloData, $pdo) {
        if (!$vueloData) return null;

        $origenId = getAeropuertoId($vueloData['origen_iata'], $pdo);
        $destinoId = getAeropuertoId($vueloData['destino_iata'], $pdo);
        $avionId = getAvionId($vueloData['modelo_avion'], $pdo);

        // Verificar si ya existe para no duplicar
        $stmtCheck = $pdo->prepare("SELECT id FROM vuelos WHERE numero_vuelo = ? AND hora_salida = ?");
        $stmtCheck->execute([$vueloData['numero_vuelo'], $vueloData['hora_salida']]);
        $existe = $stmtCheck->fetch(PDO::FETCH_ASSOC);

        if ($existe) {
            return $existe['id'];
        } else {
            $sql = "INSERT INTO vuelos (numero_vuelo, aeropuerto_origen_id, aeropuerto_destino_id, hora_salida, hora_llegada, id_avion, precio_base) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $vueloData['numero_vuelo'],
                $origenId,
                $destinoId,
                $vueloData['hora_salida'],
                $vueloData['hora_llegada'],
                $avionId,
                $vueloData['precio_base']
            ]);
            return $pdo->lastInsertId();
        }
    }

    // Obtener ID
    $realIdVueloIda = registrarVuelo($data['datos_vuelo_ida'], $pdo);
    $realIdVueloVuelta = null;
    
    if (!empty($data['datos_vuelo_regreso'])) {
        $realIdVueloVuelta = registrarVuelo($data['datos_vuelo_regreso'], $pdo);
    }

    // Generar Código Reserva con Patrón "AF-"
    $codigo_reserva = 'AF-' . strtoupper(substr(md5(uniqid()), 0, 6));

    // Insertar Reserva (ESTADO: PENDIENTE por default)
    $id_usuario = $data['id_usuario'] ?? 1;

    // CAMBIO AQUÍ: Cambiamos 'confirmada' por 'pendiente'
    $sqlReserva = "INSERT INTO reservas 
        (codigo_reserva, id_usuario, id_vuelo_ida, id_vuelo_regreso, total_pasajeros, clase, tarifa, modelo_avion, precio_final, precio_tarifa_adicional, estado, fecha_reserva) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pendiente', NOW())";

    $stmt = $pdo->prepare($sqlReserva);
    $stmt->execute([
        $codigo_reserva,
        $id_usuario,
        $realIdVueloIda,
        $realIdVueloVuelta, 
        $data['total_pasajeros'],
        $data['clase'],
        $data['tarifa'],
        $data['modelo_avion'],
        $data['precio_final'],
        $data['precio_tarifa_adicional']
    ]);
    
    $id_reserva = $pdo->lastInsertId();

    // Insertar Pasajeros y Asientos
    foreach ($data['pasajeros_data'] as $pax) {
        //Insertar Pasajero
        $stmtPax = $pdo->prepare("INSERT INTO pasajeros (id_reserva, nombre, apellido) VALUES (?, ?, ?)");
        $stmtPax->execute([$id_reserva, $pax['nombre'], $pax['apellido']]);
        $id_pasajero = $pdo->lastInsertId();

        //Insertar Asiento IDA
        if (!empty($pax['asiento_ida'])) {
            $stmtSeat = $pdo->prepare("INSERT INTO asientos_reservados (id_reserva, id_vuelo, id_pasajero, numero_asiento) VALUES (?, ?, ?, ?)");
            $stmtSeat->execute([$id_reserva, $realIdVueloIda, $id_pasajero, $pax['asiento_ida']]);
        }

        //Insertar Asiento VUELTA
        if ($realIdVueloVuelta && !empty($pax['asiento_vuelta'])) {
            $stmtSeat = $pdo->prepare("INSERT INTO asientos_reservados (id_reserva, id_vuelo, id_pasajero, numero_asiento) VALUES (?, ?, ?, ?)");
            $stmtSeat->execute([$id_reserva, $realIdVueloVuelta, $id_pasajero, $pax['asiento_vuelta']]);
        }
    }

    $pdo->commit();

    echo json_encode([
        "status" => "success",
        "codigo_reserva" => $codigo_reserva, // Esto devolverá "AF-XXXXXX"
        "message" => "Reserva guardada correctamente"
    ]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>