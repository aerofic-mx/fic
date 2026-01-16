<?php
// procesar_compra.php
require_once 'src/config.php'; // Incluye $pdo

header('Content-Type: application/json');

if (!isset($_SESSION['reserva_temp']) || !isset($_SESSION['busqueda_actual'])) {
    echo json_encode(['success' => false, 'message' => 'Sesión expirada.']);
    exit;
}

// SIMULACIÓN DE ID DE USUARIO
$userId = $_SESSION['user_id'] ?? 1;

try {
    $pdo->beginTransaction();

    $busqueda = $_SESSION['busqueda_actual'];
    $reservaData = $_SESSION['reserva_temp'];
    $criterios = $busqueda['criterios'];
    
    // --- FUNCIONES DE AYUDA ---

    function getAeropuertoId($pdo, $iata) {
        $stmt = $pdo->prepare("SELECT id FROM aeropuertos WHERE codigo_iata = ?");
        $stmt->execute([$iata]);
        return $stmt->fetchColumn(); 
    }

    function getAvionId($pdo, $modelo) {
        $stmt = $pdo->prepare("SELECT id FROM aviones WHERE modelo LIKE ? LIMIT 1");
        $stmt->execute(["%$modelo%"]);
        return $stmt->fetchColumn() ?: 1; 
    }

    // GENERADOR DE CÓDIGO DE RESERVA ÚNICO (Ej: AF-X7Z29A)
    function generarCodigoReserva() {
        $prefijo = "AF-"; // AeroFic
        $random = strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
        return $prefijo . $random;
    }

    // LÓGICA ANTI-DUPLICADOS DE VUELOS
    function obtenerOCrearVuelo($pdo, $datosVuelo) {
        // Buscamos si ya existe un vuelo idéntico
        $sqlCheck = "SELECT id FROM vuelos WHERE numero_vuelo = ? AND hora_salida = ?";
        $stmtCheck = $pdo->prepare($sqlCheck);
        $horaSalidaFormatted = date('Y-m-d H:i:s', strtotime($datosVuelo['hora_salida']));
        
        $stmtCheck->execute([$datosVuelo['numero_vuelo'], $horaSalidaFormatted]);
        $existingId = $stmtCheck->fetchColumn();

        if ($existingId) {
            return $existingId; 
        }

        // Crear vuelo si no existe
        $origenId = getAeropuertoId($pdo, $datosVuelo['origen_iata']);
        $destinoId = getAeropuertoId($pdo, $datosVuelo['destino_iata']);
        $avionId = getAvionId($pdo, $datosVuelo['avion_modelo']);
        $horaLlegadaFormatted = date('Y-m-d H:i:s', strtotime($datosVuelo['hora_llegada']));

        $sql = "INSERT INTO vuelos (numero_vuelo, aeropuerto_origen_id, aeropuerto_destino_id, hora_salida, hora_llegada, id_avion, precio_base) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $datosVuelo['numero_vuelo'],
            $origenId,
            $destinoId,
            $horaSalidaFormatted,
            $horaLlegadaFormatted,
            $avionId,
            $datosVuelo['precio_base']
        ]);
        return $pdo->lastInsertId();
    }

    // --- PROCESO DE GUARDADO ---

    // 1. GESTIÓN DE VUELOS
    $vueloIdaData = $busqueda['resultados_ida'][0];
    $idVueloIda = obtenerOCrearVuelo($pdo, $vueloIdaData);

    $idVueloVuelta = null;
    $esRedondo = ($criterios['tipo_vuelo'] === 'redondo');
    
    if ($esRedondo) {
        if (isset($busqueda['resultados_vuelta']) && !empty($busqueda['resultados_vuelta'])) {
            $vueloVueltaData = $busqueda['resultados_vuelta'][0];
        } else {
            $vueloVueltaData = [
                'numero_vuelo' => 'AF' . (intval(substr($vueloIdaData['numero_vuelo'], 2)) + 1),
                'origen_iata' => $vueloIdaData['destino_iata'],
                'destino_iata' => $vueloIdaData['origen_iata'],
                'avion_modelo' => $vueloIdaData['avion_modelo'],
                'hora_salida' => date('Y-m-d H:i:s', strtotime($vueloIdaData['hora_llegada'] . ' +3 days')),
                'hora_llegada' => date('Y-m-d H:i:s', strtotime($vueloIdaData['hora_llegada'] . ' +3 days +2 hours')),
                'precio_base' => $vueloIdaData['precio_base']
            ];
        }
        $idVueloVuelta = obtenerOCrearVuelo($pdo, $vueloVueltaData);
    }

    // 2. DATOS PARA LA RESERVA
    // Leemos los criterios que ahora SÍ vienen de la sesión gracias a buscar.php corregido
    $adultos = isset($criterios['adultos']) ? intval($criterios['adultos']) : 1;
    $ninos   = isset($criterios['ninos'])   ? intval($criterios['ninos'])   : 0;
    $bebes   = isset($criterios['bebes'])   ? intval($criterios['bebes'])   : 0;
    $totalPasajeros = count($reservaData['datos_pasajeros']);
    $precioFinal = floatval($reservaData['precio_acumulado']);

    // Cálculo Precio Tarifa Adicional
    $baseVuelos = floatval($vueloIdaData['precio_base']);
    if($esRedondo && isset($vueloVueltaData)) {
        $baseVuelos += floatval($vueloVueltaData['precio_base']);
    }
    $tuaTotal = ($esRedondo ? 1020 : 540);
    $costoBaseTotal = ($baseVuelos + $tuaTotal) * $totalPasajeros;
    $precioTarifaAdicional = $precioFinal - $costoBaseTotal;
    if ($precioTarifaAdicional < 0) $precioTarifaAdicional = 0;

    $modeloAvion = $vueloIdaData['avion_modelo'];
    
    // GENERAR CÓDIGO ÚNICO
    $codigoReserva = generarCodigoReserva();

    // 3. INSERTAR RESERVA (Con codigo_reserva y modelo_avion)
    $sqlReserva = "INSERT INTO reservas (
                        id_usuario, codigo_reserva, id_vuelo_ida, id_vuelo_regreso, 
                        total_pasajeros, clase, tarifa, modelo_avion, 
                        adultos, ninos, bebes, 
                        precio_final, precio_tarifa_adicional, estado
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pendiente')";
    
    $stmt = $pdo->prepare($sqlReserva);
    $stmt->execute([
        $userId,
        $codigoReserva, // <--- CAMPO NUEVO INSERTADO
        $idVueloIda,
        $idVueloVuelta,
        $totalPasajeros,
        $criterios['clase'] ?? 'Turista',
        $reservaData['tarifa_tipo'],
        $modeloAvion,
        $adultos,
        $ninos,
        $bebes,
        $precioFinal,
        $precioTarifaAdicional
    ]);
    
    $idReserva = $pdo->lastInsertId();

    // 4. INSERTAR PASAJEROS Y ASIENTOS
    foreach ($reservaData['datos_pasajeros'] as $i => $pax) {
        $stmtPax = $pdo->prepare("INSERT INTO pasajeros (id_reserva, nombre, apellido) VALUES (?, ?, ?)");
        $stmtPax->execute([$idReserva, $pax['nombre'], $pax['apellido']]);
        $idPax = $pdo->lastInsertId();

        // Asiento IDA
        if (isset($reservaData['asientos_ida'][$i])) {
            try {
                $stmtSeat = $pdo->prepare("INSERT INTO asientos_reservados (id_reserva, id_vuelo, id_pasajero, numero_asiento) VALUES (?, ?, ?, ?)");
                $stmtSeat->execute([$idReserva, $idVueloIda, $idPax, $reservaData['asientos_ida'][$i]]);
            } catch (PDOException $e) { }
        }

        // Asiento VUELTA
        if ($esRedondo && $idVueloVuelta && isset($reservaData['asientos_vuelta'][$i])) {
            try {
                $stmtSeat = $pdo->prepare("INSERT INTO asientos_reservados (id_reserva, id_vuelo, id_pasajero, numero_asiento) VALUES (?, ?, ?, ?)");
                $stmtSeat->execute([$idReserva, $idVueloVuelta, $idPax, $reservaData['asientos_vuelta'][$i]]);
            } catch (PDOException $e) { }
        }
    }

    $pdo->commit();
    
    // Devolvemos el orderID (id numérico) Y el codigo_reserva para mostrarlo en la confirmación
    echo json_encode([
        'success' => true, 
        'orderID' => $idReserva, 
        'codigoReserva' => $codigoReserva 
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log("Error DB: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>