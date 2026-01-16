<?php
// ticket.php
require_once 'src/config.php'; 

$codigoReservacion = isset($_GET['code']) ? htmlspecialchars($_GET['code']) : '';

if (empty($codigoReservacion)) {
    header("Location: index.php");
    exit;
}

// VARIABLES INICIALES
$reservaData = [];
$vueloIda = [];
$vueloVuelta = null;
$clase = 'Turista';
$numPasajeros = 1;
$esRedondo = false;

// ---------------------------------------------------------
// ESCENARIO 1: FLUJO WEB (Datos en Sesión)
// ---------------------------------------------------------
if (isset($_SESSION['reserva_temp']) && isset($_SESSION['busqueda_actual']) && 
    (!isset($_GET['from_app']))) { // Flag opcional para forzar modo App

    $busqueda = $_SESSION['busqueda_actual'];
    $reservaData = $_SESSION['reserva_temp'];
    $criterios = $busqueda['criterios'];
    
    $numPasajeros = intval($criterios['pasajeros']);
    $clase = ucfirst($criterios['clase'] ?? 'Turista');
    $esRedondo = ($criterios['tipo_vuelo'] === 'redondo');

    $vueloIda = $busqueda['resultados_ida'][0];
    
    if ($esRedondo) {
        if (isset($busqueda['resultados_vuelta']) && !empty($busqueda['resultados_vuelta'])) {
            $vueloVuelta = $busqueda['resultados_vuelta'][0];
        } else {
            // Lógica de simulación si aplica
            $vueloVuelta = $vueloIda; // Placeholder
        }
    }

} 
// ---------------------------------------------------------
// ESCENARIO 2: FLUJO APP / CONSULTA EXTERNA (Datos desde BD)
// ---------------------------------------------------------
else {
    try {
        // 1. Obtener Datos Generales de la Reserva
        $stmt = $pdo->prepare("SELECT * FROM reservas WHERE codigo_reserva = ?");
        $stmt->execute([$codigoReservacion]);
        $reservaDB = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$reservaDB) {
            die("Error: Reserva no encontrada.");
        }

        $numPasajeros = $reservaDB['total_pasajeros'];
        $clase = ucfirst($reservaDB['clase']);
        $esRedondo = !empty($reservaDB['id_vuelo_regreso']);

        // 2. Obtener Vuelo IDA
        $stmtV = $pdo->prepare("SELECT v.*, 
            a1.codigo_iata as origen_iata, a1.ciudad as origen_ciudad,
            a2.codigo_iata as destino_iata, a2.ciudad as destino_ciudad
            FROM vuelos v 
            JOIN aeropuertos a1 ON v.aeropuerto_origen_id = a1.id
            JOIN aeropuertos a2 ON v.aeropuerto_destino_id = a2.id
            WHERE v.id = ?");
        $stmtV->execute([$reservaDB['id_vuelo_ida']]);
        $vueloIda = $stmtV->fetch(PDO::FETCH_ASSOC);

        // 3. Obtener Vuelo VUELTA (si existe)
        if ($esRedondo) {
            $stmtV->execute([$reservaDB['id_vuelo_regreso']]);
            $vueloVuelta = $stmtV->fetch(PDO::FETCH_ASSOC);
        }

        // 4. Obtener Pasajeros y Asientos
        $stmtP = $pdo->prepare("SELECT p.id, p.nombre, p.apellido FROM pasajeros p WHERE p.id_reserva = ?");
        $stmtP->execute([$reservaDB['id']]);
        $pasajerosDB = $stmtP->fetchAll(PDO::FETCH_ASSOC);

        // Reconstruir estructura para la vista
        $reservaData['datos_pasajeros'] = [];
        $reservaData['asientos_ida'] = [];
        $reservaData['asientos_vuelta'] = [];

        $i = 1;
        foreach ($pasajerosDB as $p) {
            $reservaData['datos_pasajeros'][$i] = [
                'nombre' => $p['nombre'],
                'apellido' => $p['apellido']
            ];

            // Buscar asiento IDA
            $stmtS = $pdo->prepare("SELECT numero_asiento FROM asientos_reservados WHERE id_reserva = ? AND id_pasajero = ? AND id_vuelo = ?");
            $stmtS->execute([$reservaDB['id'], $p['id'], $reservaDB['id_vuelo_ida']]);
            $reservaData['asientos_ida'][$i] = $stmtS->fetchColumn() ?: 'ASIG';

            // Buscar asiento VUELTA
            if ($esRedondo) {
                $stmtS->execute([$reservaDB['id'], $p['id'], $reservaDB['id_vuelo_regreso']]);
                $reservaData['asientos_vuelta'][$i] = $stmtS->fetchColumn() ?: 'ASIG';
            }
            $i++;
        }

    } catch (Exception $e) {
        die("Error al recuperar el ticket: " . $e->getMessage());
    }
}

// 3. Consultar Estado Actual (Para mostrar en el ticket)
$estadoCheckIn = "PENDIENTE"; 
try {
    $stmt = $pdo->prepare("SELECT estado FROM reservas WHERE codigo_reserva = ?");
    $stmt->execute([$codigoReservacion]);
    $estadoDB = $stmt->fetchColumn();
    if ($estadoDB) $estadoCheckIn = strtoupper($estadoDB);
} catch (Exception $e) { }

// --- FUNCIÓN DE FECHA ---
function fechaFormato($fecha) {
    if(!$fecha) return 'N/A';
    $ts = strtotime($fecha);
    $meses = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
    return date('d', $ts) . ' ' . $meses[date('n', $ts) - 1] . ' ' . date('Y', $ts);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Pases de Abordar - AeroFic</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    
    <link rel="stylesheet" href="public/css/style.css"> 
    
    <style>
        /* Ajustes específicos para verse bien en el celular */
        @media (max-width: 768px) {
            .ticket-card { transform: scale(0.95); margin: 10px auto; width: 100%; }
            .ticket-actions { position: fixed; bottom: 0; left: 0; width: 100%; background: white; padding: 15px; box-shadow: 0 -2px 10px rgba(0,0,0,0.1); z-index: 100; display: flex; justify-content: space-around; }
            .page-container { padding-bottom: 80px; } /* Espacio para el botón flotante */
            .ticket-stub { display: none; } /* Ocultar el talón en móvil para ahorrar espacio (opcional) */
            .ticket-main { border-right: none; border-radius: 16px; }
        }
    </style>
</head>
<body class="ticket-mode">

    <div class="ticket-actions no-print">
        <button onclick="window.print()" class="btn-print">
            <i class="fa-solid fa-print"></i> Guardar PDF
        </button>
        <a href="index.php" class="link-back" style="display:none;">Volver</a> 
    </div>

    <div class="page-container" id="ticket-page-container">
        
        <?php for ($i = 1; $i <= $numPasajeros; $i++): 
            $pax = $reservaData['datos_pasajeros'][$i];
            $nombreCompleto = $pax['nombre'] . ' ' . $pax['apellido'];
            $nombreCorto = explode(' ', $pax['nombre'])[0];
            
            $asientoIda = $reservaData['asientos_ida'][$i] ?? 'PEND';
            $asientoVuelta = $reservaData['asientos_vuelta'][$i] ?? 'PEND';
        ?>

            <div class="flight-section-title">
                <i class="fa-solid fa-plane-departure"></i> Vuelo de Ida
            </div>

            <div class="ticket-card">
                <div class="ticket-main">
                    
                    <div class="ticket-header">
                        <div class="brand-logo"><i class="fa-solid fa-plane-up"></i> AeroFic</div>
                        <div class="class-pill"><?php echo $clase; ?></div>
                    </div>

                    <div class="route-display">
                        <div class="city-group">
                            <span class="city-iata"><?php echo $vueloIda['origen_iata']; ?></span>
                            <span class="city-name"><?php echo $vueloIda['origen_ciudad']; ?></span>
                        </div>
                        <div class="flight-icon-center"><i class="fa-solid fa-plane"></i></div>
                        <div class="city-group align-right">
                            <span class="city-iata"><?php echo $vueloIda['destino_iata']; ?></span>
                            <span class="city-name"><?php echo $vueloIda['destino_ciudad']; ?></span>
                        </div>
                    </div>

                    <div class="info-grid">
                        <div class="info-item">
                            <span class="label">PASAJERO</span>
                            <span class="value"><?php echo $nombreCompleto; ?></span>
                        </div>
                        <div class="info-item">
                            <span class="label">RESERVA</span>
                            <span class="value"><?php echo $codigoReservacion; ?></span>
                        </div>
                        <div class="info-item">
                            <span class="label">FECHA</span>
                            <span class="value"><?php echo fechaFormato($vueloIda['hora_salida']); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="label">HORA</span>
                            <span class="value"><?php echo date('H:i', strtotime($vueloIda['hora_salida'])); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="label">ASIENTO</span>
                            <span class="value"><?php echo $asientoIda; ?></span>
                        </div>
                        <div class="info-item">
                            <span class="label">ESTADO</span>
                            <span class="value <?php echo ($estadoCheckIn == 'CONFIRMADA' ? 'status-confirmed' : 'status-pending'); ?>">
                                <?php echo $estadoCheckIn; ?>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="ticket-stub">
                    <div class="stub-route">
                        <?php echo $vueloIda['origen_iata']; ?> 
                        <i class="fa-solid fa-arrow-right stub-arrow"></i> 
                        <?php echo $vueloIda['destino_iata']; ?>
                    </div>
                    <div class="stub-info">
                        <div class="info-item">
                            <span class="label">PASAJERO</span>
                            <span class="value"><?php echo $nombreCorto; ?></span>
                        </div>
                        <div class="info-item">
                            <span class="label">ASIENTO</span>
                            <span class="value"><?php echo $asientoIda; ?></span>
                        </div>
                    </div>
                    <div class="barcode-area"></div>
                </div>
            </div>

            <?php if ($esRedondo && $vueloVuelta): ?>
                <div class="flight-section-title return-label">
                    <i class="fa-solid fa-plane-arrival"></i> Vuelo de Regreso
                </div>
                <div class="ticket-card">
                    <div class="ticket-main">
                        <div class="ticket-header">
                            <div class="brand-logo"><i class="fa-solid fa-plane-up"></i> AeroFic</div>
                            <div class="class-pill"><?php echo $clase; ?></div>
                        </div>

                        <div class="route-display">
                            <div class="city-group">
                                <span class="city-iata"><?php echo $vueloVuelta['origen_iata']; ?></span>
                                <span class="city-name"><?php echo $vueloVuelta['origen_ciudad']; ?></span>
                            </div>
                            <div class="flight-icon-center return"><i class="fa-solid fa-plane"></i></div>
                            <div class="city-group align-right">
                                <span class="city-iata"><?php echo $vueloVuelta['destino_iata']; ?></span>
                                <span class="city-name"><?php echo $vueloVuelta['destino_ciudad']; ?></span>
                            </div>
                        </div>

                        <div class="info-grid">
                            <div class="info-item">
                                <span class="label">PASAJERO</span>
                                <span class="value"><?php echo $nombreCompleto; ?></span>
                            </div>
                            <div class="info-item">
                                <span class="label">RESERVA</span>
                                <span class="value"><?php echo $codigoReservacion; ?></span>
                            </div>
                            <div class="info-item">
                                <span class="label">FECHA</span>
                                <span class="value"><?php echo fechaFormato($vueloVuelta['hora_salida']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="label">HORA</span>
                                <span class="value"><?php echo date('H:i', strtotime($vueloVuelta['hora_salida'])); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="label">ASIENTO</span>
                                <span class="value"><?php echo $asientoVuelta; ?></span>
                            </div>
                            <div class="info-item">
                                <span class="label">ESTADO</span>
                                <span class="value <?php echo ($estadoCheckIn == 'CONFIRMADA' ? 'status-confirmed' : 'status-pending'); ?>">
                                    <?php echo $estadoCheckIn; ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="ticket-stub">
                        <div class="stub-route">
                            <?php echo $vueloVuelta['origen_iata']; ?> 
                            <i class="fa-solid fa-arrow-right stub-arrow"></i> 
                            <?php echo $vueloVuelta['destino_iata']; ?>
                        </div>
                        <div class="stub-info">
                            <div class="info-item">
                                <span class="label">PASAJERO</span>
                                <span class="value"><?php echo $nombreCorto; ?></span>
                            </div>
                            <div class="info-item">
                                <span class="label">ASIENTO</span>
                                <span class="value"><?php echo $asientoVuelta; ?></span>
                            </div>
                        </div>
                        <div class="barcode-area"></div>
                    </div>
                </div>
            <?php endif; ?>

            <div style="page-break-after: always;"></div>

        <?php endfor; ?>
    </div>
</body>
</html>