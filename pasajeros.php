<?php

require_once 'src/config.php';
require_once 'src/Vistas/header.php';

if (!isset($_SESSION['busqueda_actual'])) {
    echo "<script>window.location.href='index.php';</script>";
    exit;
}

$busqueda = $_SESSION['busqueda_actual'];
$criterios = $busqueda['criterios'];
$numPasajeros = intval($criterios['pasajeros']);

// PERSISTENCIA DE DATOS (Guardar selección anterior)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['precio_final'])) {
    // Viene de reserva.php (eligió tarifa)
    $_SESSION['reserva_temp'] = [
        'tarifa_tipo' => $_POST['tarifa_seleccionada'],
        'precio_acumulado' => floatval($_POST['precio_final']),
        'asientos_ida' => [],
        'asientos_vuelta' => [],
        'datos_pasajeros' => []
    ];
    $fase = 'ida';
} elseif (isset($_SESSION['reserva_temp'])) {
    // Viene de procesar_tramo.php (cambio de fase)
    $fase = $_GET['tramo'] ?? 'ida';
} else {
    // Acceso directo inválido
    echo "<script>window.location.href='index.php';</script>";
    exit;
}

// RECUPERAR ÍNDICE GUARDADO EN RESERVA.PHP 
$idxSeleccionado = $_SESSION['indice_vuelo_seleccionado'] ?? 0;

// SELECCIÓN DEL VUELO ACTUAL
if ($fase === 'vuelta') {
    if (isset($busqueda['resultados_vuelta']) && !empty($busqueda['resultados_vuelta'])) {
        $vueloActual = $busqueda['resultados_vuelta'][0];
    } else {
        // Obtener datos base de la ida
        $idxIda = $_SESSION['indice_vuelo_seleccionado'] ?? 0;
        $vueloIda = $busqueda['resultados_ida'][$idxIda];
        
        // DEFINIR FECHA
        if (!empty($criterios['fecha_regreso'])) {
            $fechaRegresoYMD = $criterios['fecha_regreso'];
        } else {
            $fechaRegresoYMD = date('Y-m-d', strtotime($vueloIda['hora_llegada'] . ' +3 days'));
        }

        require_once 'src/Helpers/FlightGenerator.php';
        
        // Generar vuelos reales
        $vuelosGenerados = FlightGenerator::generarVuelos(
            $vueloIda['aeropuerto_destino_id'], 
            $vueloIda['aeropuerto_origen_id'], 
            $fechaRegresoYMD,
            $criterios['clase'] ?? 'Turista', 
            $pdo
        );
        
        if (!empty($vuelosGenerados)) {
            $vueloActual = $vuelosGenerados[0];
        } else {
            $vueloActual = $vueloIda;
            $vueloActual['numero_vuelo'] = 'AFCO9999';
        }
    }
    
    $tituloTramo = "Vuelo de Regreso";
    $origen = $vueloActual['origen_iata'];
    $destino = $vueloActual['destino_iata'];

} else {
    // Fase IDA
        $vueloActual = $busqueda['resultados_ida'][$idxSeleccionado];
    
    $tituloTramo = "Vuelo de Ida";
    $origen = $vueloActual['origen_iata'];
    $destino = $vueloActual['destino_iata'];
    $fase = 'ida';
}

// CONSULTA DE ASIENTOS OCUPADOS
$ocupadosDB = [];
try {
    $sql = "SELECT ar.numero_asiento 
            FROM asientos_reservados ar
            JOIN vuelos v ON ar.id_vuelo = v.id
            WHERE v.numero_vuelo = ? AND v.hora_salida = ?";
    
    $stmt = $pdo->prepare($sql);
    $fechaSalidaSQL = date('Y-m-d H:i:s', strtotime($vueloActual['hora_salida']));
    $stmt->execute([$vueloActual['numero_vuelo'], $fechaSalidaSQL]);
    
    $ocupadosDB = $stmt->fetchAll(PDO::FETCH_COLUMN);

} catch (Exception $e) {
    error_log("Error buscando asientos: " . $e->getMessage());
}

// Configuración del Avión
$modeloAvionTexto = $vueloActual['avion_modelo'] ?? 'Aeronave asignada';

$configAvion = [
    'modelo' => $modeloAvionTexto, 
    'filas' => 20,
    'distribucion' => '3-3',
    'ocupados' => $ocupadosDB 
];
$grupos = explode('-', $configAvion['distribucion']);
$letras = range('A', 'Z');
?>

<div class="container my-4">
    
    <div class="text-center mb-5">
        <h2 class="section-title mb-3">Elige tus asientos</h2>
        
        <div class="flight-route-header">
            <span class="tramo-badge"><?php echo $tituloTramo; ?></span>
            <span class="route-codes">
                <?php echo $origen; ?> <i class="fa-solid fa-arrow-right mx-2 text-accent"></i> <?php echo $destino; ?>
            </span>
            <span class="plane-info text-muted">
                • <i class="fa-solid fa-plane me-1"></i> <?php echo $configAvion['modelo']; ?>
            </span>
        </div>
    </div>

    <form id="form-asientos" action="procesar_tramo.php" method="POST">
        <input type="hidden" name="fase_actual" value="<?php echo $fase; ?>">
        <input type="hidden" name="tipo_viaje" value="<?php echo $criterios['tipo_vuelo']; ?>">
        
        <div class="seat-selection-layout">
            
            <div class="passenger-panel">
                <div class="card p-3 sticky-panel">
                    <h4 class="mb-3">Pasajeros</h4>
                    <div class="alert alert-info text-xs mb-3">
                        <i class="fa-solid fa-circle-info"></i> Ingresa los nombres tal como aparecen en la identificación.
                    </div>

                    <div class="passenger-list">
                        <?php for ($i = 1; $i <= $numPasajeros; $i++): 
                            $nombrePrevio = $_SESSION['reserva_temp']['datos_pasajeros'][$i]['nombre'] ?? '';
                            $apellidoPrevio = $_SESSION['reserva_temp']['datos_pasajeros'][$i]['apellido'] ?? '';
                            $readonly = ($fase === 'vuelta') ? 'readonly' : ''; 
                        ?>
                            <div class="pax-card <?php echo $i === 1 ? 'active' : ''; ?>" 
                                 data-id="pax_<?php echo $i; ?>"
                                 id="card_pax_<?php echo $i; ?>">
                                
                                <div class="pax-card-header">
                                    <div class="pax-identity">
                                        <div class="pax-icon"><i class="fa-solid fa-user"></i></div>
                                        <span class="pax-label">Pasajero <?php echo $i; ?></span>
                                    </div>
                                    <span class="pax-seat-display">Sin asignar</span>
                                </div>

                                <div class="pax-inputs-container mt-3">
                                    <div class="row g-2">
                                        <div class="col-6">
                                            <div class="modern-input-wrapper">
                                                <input type="text" name="nombres[<?php echo $i; ?>]" class="form-control-modern" placeholder="Nombre(s)" value="<?php echo $nombrePrevio; ?>" <?php echo $readonly; ?> required>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="modern-input-wrapper">
                                                <input type="text" name="apellidos[<?php echo $i; ?>]" class="form-control-modern" placeholder="Apellidos" value="<?php echo $apellidoPrevio; ?>" <?php echo $readonly; ?> required>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <input type="hidden" name="asientos_seleccionados[<?php echo $i; ?>]" id="input_pax_<?php echo $i; ?>" required>
                            </div>
                        <?php endfor; ?>
                    </div>

                    <div class="price-summary mt-4 pt-3 border-top">
                        <button type="submit" class="btn btn-primary w-100 mt-2 btn-lg shadow-sm">
                            <?php if ($fase === 'ida' && $criterios['tipo_vuelo'] === 'redondo'): ?>
                                Siguiente Vuelo <i class="fa-solid fa-plane-arrival ms-2"></i>
                            <?php else: ?>
                                Finalizar y Pagar <i class="fa-solid fa-check ms-2"></i>
                            <?php endif; ?>
                        </button>
                    </div>
                </div>
            </div>

            <div class="plane-panel">
                <div class="seat-map-container">
                    <div class="cockpit-nose"></div>
                    <div class="map-legend">
                        <div class="legend-item"><span class="box available"></span> Disponible</div>
                        <div class="legend-item"><span class="box selected"></span> Tu Selección</div>
                        <div class="legend-item"><span class="box occupied"></span> Ocupado</div>
                    </div>

                    <div class="seat-grid-fuselage">
                        <?php 
                        $filaNum = 1;
                        for ($f = 1; $f <= $configAvion['filas']; $f++): 
                            $idxLetra = 0;
                        ?>
                            <div class="plane-row">
                                <div class="row-number"><?php echo $f; ?></div>
                                <?php foreach ($grupos as $gIndex => $cantidad): ?>
                                    <div class="seat-group">
                                        <?php for ($s = 0; $s < $cantidad; $s++):
                                            $letra = $letras[$idxLetra];
                                            $asientoId = $f . $letra;
                                            $isOccupied = in_array($asientoId, $configAvion['ocupados']);
                                            $idxLetra++;
                                        ?>
                                            <div class="seat <?php echo $isOccupied ? 'occupied' : ''; ?>" data-seat="<?php echo $asientoId; ?>">
                                                <?php echo $letra; ?>
                                            </div>
                                        <?php endfor; ?>
                                    </div>
                                    <?php if ($gIndex < count($grupos) - 1): ?><div class="aisle"></div><?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        <?php endfor; ?>
                    </div>
                    <div class="plane-tail"></div>
                </div>
            </div>
        </div>
    </form>
</div>

<div id="seat-config" data-first-pax="pax_1"></div>

<?php require_once 'src/Vistas/footer.php'; ?>