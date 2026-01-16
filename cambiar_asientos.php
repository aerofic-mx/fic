<?php
// cambiar_asientos.php
require_once 'src/config.php';
require_once 'src/Vistas/header.php';

// 1. LÓGICA DE INICIALIZACIÓN (Cargar datos de la BD a la Sesión de Edición)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['codigo_reserva'])) {
    
    $codigo = $_POST['codigo_reserva'];
    
    // Buscar Reserva
    $stmt = $pdo->prepare("SELECT * FROM reservas WHERE codigo_reserva = ?");
    $stmt->execute([$codigo]);
    $reserva = $stmt->fetch();

    if (!$reserva) {
        echo "<script>window.location.href='index.php';</script>";
        exit;
    }

    if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] != $reserva['id_usuario']) {
        ?>
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
            <link rel="stylesheet" href="public/css/estilos.css">
            <style>body { font-family: sans-serif; background-color: #f8fafc; }</style>
        </head>
        <body>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        title: '¡Alto ahí!',
                        text: 'Esta reserva pertenece a otro usuario. Por seguridad, no puedes modificar los asientos.',
                        icon: 'error',
                        confirmButtonText: 'Entendido',
                        confirmButtonColor: '#DC3545',
                        allowOutsideClick: false
                    }).then((result) => {
                        window.location.href = 'index.php';
                    });
                });
            </script>
        </body>
        </html>
        <?php
        exit;
    }

    // Buscar Vuelos
    $stmtV = $pdo->prepare("SELECT * FROM vuelos WHERE id = ?");
    $stmtV->execute([$reserva['id_vuelo_ida']]);
    $vueloIda = $stmtV->fetch();
    
    // Obtener modelo avión (Ida y Vuelta)
    $stmtA = $pdo->prepare("SELECT modelo FROM aviones WHERE id = ?");
    $stmtA->execute([$vueloIda['id_avion']]);
    $modeloIda = $stmtA->fetchColumn();
    $vueloIda['avion_modelo'] = $modeloIda;

    $vueloVuelta = null;
    if ($reserva['id_vuelo_regreso']) {
        $stmtV->execute([$reserva['id_vuelo_regreso']]);
        $vueloVuelta = $stmtV->fetch();
        $stmtA->execute([$vueloVuelta['id_avion']]);
        $vueloVuelta['avion_modelo'] = $stmtA->fetchColumn();
    }

    // Buscar Pasajeros y sus Asientos Actuales
    $sqlPax = "SELECT p.id, p.nombre, p.apellido 
               FROM pasajeros p WHERE p.id_reserva = ?";
    $stmtPax = $pdo->prepare($sqlPax);
    $stmtPax->execute([$reserva['id']]);
    $pasajerosDB = $stmtPax->fetchAll();

    $datosPasajeros = [];
    $asientosIdaActuales = [];
    $asientosVueltaActuales = [];

    foreach ($pasajerosDB as $i => $p) {
        // Usamos índice base 1 para compatibilidad con main.js
        $idx = $i + 1; 
        
        $datosPasajeros[$idx] = [
            'id_db' => $p['id'], // Guardamos ID real para el UPDATE
            'nombre' => $p['nombre'],
            'apellido' => $p['apellido']
        ];

        // Buscar asiento IDA
        $stmtSeat = $pdo->prepare("SELECT numero_asiento FROM asientos_reservados WHERE id_reserva = ? AND id_pasajero = ? AND id_vuelo = ?");
        $stmtSeat->execute([$reserva['id'], $p['id'], $reserva['id_vuelo_ida']]);
        $asientosIdaActuales[$idx] = $stmtSeat->fetchColumn() ?: '';

        // Buscar asiento VUELTA
        if ($vueloVuelta) {
            $stmtSeat->execute([$reserva['id'], $p['id'], $reserva['id_vuelo_regreso']]);
            $asientosVueltaActuales[$idx] = $stmtSeat->fetchColumn() ?: '';
        }
    }

    // GUARDAR EN SESIÓN DE EDICIÓN
    $_SESSION['edicion_reserva'] = [
        'id_reserva' => $reserva['id'],
        'codigo' => $codigo,
        'tipo_vuelo' => $reserva['id_vuelo_regreso'] ? 'redondo' : 'sencillo',
        'vuelo_ida' => $vueloIda,
        'vuelo_vuelta' => $vueloVuelta,
        'datos_pasajeros' => $datosPasajeros,
        'asientos_ida_old' => $asientosIdaActuales, // Para referencia
        'asientos_vuelta_old' => $asientosVueltaActuales,
        
        // Estos serán los que el usuario modifique
        'asientos_ida_new' => $asientosIdaActuales, 
        'asientos_vuelta_new' => $asientosVueltaActuales 
    ];
    
    $fase = 'ida';

} elseif (isset($_SESSION['edicion_reserva'])) {
    // Si ya estamos navegando (GET)
    $fase = $_GET['tramo'] ?? 'ida';
} else {
    header('Location: index.php');
    exit;
}

// 2. PREPARAR DATOS PARA LA VISTA
$datosEdicion = $_SESSION['edicion_reserva'];
$numPasajeros = count($datosEdicion['datos_pasajeros']);

if ($fase === 'vuelta' && $datosEdicion['tipo_vuelo'] === 'redondo') {
    $vueloActual = $datosEdicion['vuelo_vuelta'];
    $tituloTramo = "Cambiar Asientos - Regreso";
    $asientosPreseleccionados = $datosEdicion['asientos_vuelta_new']; // Cargamos lo que tenga guardado (o lo viejo)
} else {
    $vueloActual = $datosEdicion['vuelo_ida'];
    $tituloTramo = "Cambiar Asientos - Ida";
    $asientosPreseleccionados = $datosEdicion['asientos_ida_new'];
    $fase = 'ida';
}

// Obtener ciudades (solo para mostrar bonito)
$stmtC = $pdo->prepare("SELECT codigo_iata FROM aeropuertos WHERE id = ?");
$stmtC->execute([$vueloActual['aeropuerto_origen_id']]);
$origen = $stmtC->fetchColumn();
$stmtC->execute([$vueloActual['aeropuerto_destino_id']]);
$destino = $stmtC->fetchColumn();

// 3. OBTENER ASIENTOS OCUPADOS (EXCLUYENDO LOS DEL USUARIO ACTUAL)
$ocupadosDB = [];
try {
    $sql = "SELECT numero_asiento FROM asientos_reservados 
            WHERE id_vuelo = ? AND id_reserva != ?"; // <--- Excluir mi reserva
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$vueloActual['id'], $datosEdicion['id_reserva']]);
    $ocupadosDB = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) { }

// Configuración Avión
$configAvion = [
    'modelo' => $vueloActual['avion_modelo'],
    'filas' => 20,
    'distribucion' => '3-3',
    'ocupados' => $ocupadosDB
];
$grupos = explode('-', $configAvion['distribucion']);
$letras = range('A', 'Z');
?>

<div class="container my-4">
    <div class="text-center mb-5">
        <h2 class="section-title mb-3">Gestión de Asientos</h2>
        <div class="flight-route-header">
            <span class="tramo-badge bg-warning text-dark"><?php echo $tituloTramo; ?></span>
            <span class="route-codes">
                <?php echo $origen; ?> <i class="fa-solid fa-arrow-right mx-2 text-accent"></i> <?php echo $destino; ?>
            </span>
            <span class="plane-info text-muted">
                • <?php echo $configAvion['modelo']; ?>
            </span>
        </div>
    </div>

    <form id="form-asientos" action="procesar_cambio_asiento.php" method="POST">
        <input type="hidden" name="fase_actual" value="<?php echo $fase; ?>">
        
        <div class="seat-selection-layout">
            
            <div class="passenger-panel">
                <div class="card p-3 sticky-panel">
                    <h4 class="mb-3">Pasajeros</h4>
                    
                    <div class="passenger-list">
                        <?php foreach ($datosEdicion['datos_pasajeros'] as $i => $pax): 
                            $asientoActual = $asientosPreseleccionados[$i];
                        ?>
                            <div class="pax-card <?php echo $i === 1 ? 'active' : ''; ?>" 
                                 data-id="pax_<?php echo $i; ?>"
                                 id="card_pax_<?php echo $i; ?>">
                                
                                <div class="pax-card-header">
                                    <div class="pax-identity">
                                        <div class="pax-icon"><i class="fa-solid fa-user"></i></div>
                                        <div class="d-flex flex-column ms-2">
                                            <span class="pax-label fw-bold"><?php echo $pax['nombre'] . ' ' . $pax['apellido']; ?></span>
                                        </div>
                                    </div>
                                    <span class="pax-seat-display"><?php echo $asientoActual ?: 'Sin Asiento'; ?></span>
                                </div>

                                <input type="hidden" 
                                       name="asientos_seleccionados[<?php echo $i; ?>]" 
                                       id="input_pax_<?php echo $i; ?>" 
                                       value="<?php echo $asientoActual; ?>" 
                                       required>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="price-summary mt-4 pt-3 border-top">
                        <button type="submit" class="btn btn-primary w-100 mt-2 btn-lg shadow-sm">
                            <?php if ($fase === 'ida' && $datosEdicion['tipo_vuelo'] === 'redondo'): ?>
                                Confirmar Ida y Ver Regreso <i class="fa-solid fa-arrow-right"></i>
                            <?php else: ?>
                                Confirmar Cambios <i class="fa-solid fa-save"></i>
                            <?php endif; ?>
                        </button>
                        <a href="index.php" class="btn btn-link text-muted w-100 mt-2">Cancelar</a>
                    </div>
                </div>
            </div>

            <div class="plane-panel">
                <div class="seat-map-container">
                    <div class="cockpit-nose"></div>
                    <div class="map-legend">
                        <div class="legend-item"><span class="box available"></span> Libre</div>
                        <div class="legend-item"><span class="box selected"></span> Tu Asiento</div>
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
                                            // Verificar si este asiento es uno de los que el usuario ya tiene seleccionados
                                            $isSelected = in_array($asientoId, $asientosPreseleccionados);
                                            
                                            $claseExtra = $isSelected ? 'selected' : ($isOccupied ? 'occupied' : '');
                                            $idxLetra++;
                                        ?>
                                            <div class="seat <?php echo $claseExtra; ?>" 
                                                 data-seat="<?php echo $asientoId; ?>">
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