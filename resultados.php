<?php
// resultados.php
require_once 'src/config.php';
require_once 'src/Vistas/header.php';

// Validar que haya una búsqueda activa
if (!isset($_SESSION['busqueda_actual'])) {
    echo "<script>window.location.href='index.php';</script>";
    exit;
}

$busqueda = $_SESSION['busqueda_actual'];
$vuelos = $busqueda['resultados_ida'];
$criterios = $busqueda['criterios'];
$esRedondo = ($criterios['tipo_vuelo'] === 'redondo');

// Función auxiliar para formatear fecha en español
function formatearFecha($fechaStr) {
    $dias = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];
    $meses = ['', 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
    
    $timestamp = strtotime($fechaStr);
    $diaSemana = $dias[date('w', $timestamp)];
    $dia = date('j', $timestamp);
    $mes = $meses[date('n', $timestamp)];
    
    return "$diaSemana, $dia $mes";
}
?>

<div class="container my-4">
    <div class="results-header-card">
        <div class="header-route">
            <i class="fa-solid fa-plane-departure"></i>
            <h2>Vuelos a <?php echo htmlspecialchars($vuelos[0]['destino_ciudad'] ?? 'Destino'); ?></h2>
        </div>
        
        <div class="trip-summary">
            <div class="summary-item">
                <span class="label">Salida:</span>
                <span class="value"><?php echo formatearFecha($criterios['fecha_salida']); ?></span>
            </div>
            
            <?php if ($esRedondo && !empty($criterios['fecha_regreso'])): ?>
                <div class="summary-separator">|</div>
                <div class="summary-item">
                    <span class="label">Regreso:</span>
                    <span class="value"><?php echo formatearFecha($criterios['fecha_regreso']); ?></span>
                </div>
            <?php endif; ?>
            
            <div class="summary-separator">|</div>
            <div class="summary-item">
                <span class="value"><?php echo $criterios['pasajeros']; ?> Pasajero(s)</span>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mt-4 mb-2 px-1">
        <h5 class="text-muted fw-normal mb-0">
            Se encontraron <strong><?php echo count($vuelos); ?></strong> opciones
        </h5>
    </div>

    <div class="flights-grid mt-2">
        <?php if (empty($vuelos)): ?>
            <div class="no-results-card">
                <div class="icon-box">
                    <i class="fa-solid fa-plane-slash"></i>
                </div>
                <h3>No encontramos vuelos para esta fecha</h3>
                <p>Intenta cambiar los filtros o seleccionar otro día.</p>
                <a href="index.php" class="btn btn-outline">Nueva Búsqueda</a>
            </div>
        <?php else: ?>
            
            <?php foreach ($vuelos as $index => $vuelo): 
                // 1. CÁLCULO DE FECHAS
                $salidaTS = strtotime($vuelo['hora_salida']);
                $llegadaTS = strtotime($vuelo['hora_llegada']);
                $diaSalida = date('Y-m-d', $salidaTS);
                $diaLlegada = date('Y-m-d', $llegadaTS);
                $diaSiguiente = ($diaLlegada > $diaSalida);
                
                // 2. CÁLCULO DE PRECIO REAL (IDA + VUELTA)
                $precioVisual = floatval($vuelo['precio_base']);
                
                if ($esRedondo) {
                    if (isset($busqueda['resultados_vuelta']) && !empty($busqueda['resultados_vuelta'])) {
                        $vueloVueltaTemp = $busqueda['resultados_vuelta'][0];
                        $precioVisual += floatval($vueloVueltaTemp['precio_base']);
                    } else {
                        $precioVisual += floatval($vuelo['precio_base']);
                    }
                }
            ?>
                <div class="card flight-card">
                    <div class="flight-identity">
                        <div class="airline-logo-placeholder">
                            <i class="fa-solid fa-plane-up"></i>
                        </div>
                        <div class="flight-codes">
                            <span class="flight-number">Vuelo <?php echo $vuelo['numero_vuelo']; ?></span>
                            <span class="aircraft-model"><?php echo $vuelo['avion_modelo']; ?></span>
                        </div>
                    </div>

                    <div class="flight-itinerary">
                        <div class="time-group text-right">
                            <span class="time-large"><?php echo date('H:i', $salidaTS); ?></span>
                            <span class="city-code"><?php echo $vuelo['origen_iata']; ?></span>
                            <span class="date-small d-none d-md-block"><?php echo formatearFecha($vuelo['hora_salida']); ?></span>
                        </div>

                        <div class="duration-visual">
                            <span class="duration-text"><?php echo $vuelo['duracion']; ?></span>
                            <div class="line-graphic">
                                <div class="dot"></div>
                                <div class="line"></div>
                                <i class="fa-solid fa-plane"></i>
                                <div class="line"></div>
                                <div class="dot"></div>
                            </div>
                            <span class="stop-info text-success">Directo</span>
                        </div>

                        <div class="time-group text-left">
                            <span class="time-large"><?php echo date('H:i', $llegadaTS); ?></span>
                            <span class="city-code"><?php echo $vuelo['destino_iata']; ?></span>
                            <span class="date-small">
                                <span class="d-none d-md-inline"><?php echo formatearFecha($vuelo['hora_llegada']); ?></span>
                                <?php if($diaSiguiente): ?>
                                    <span class="next-day-badge" title="Llega al día siguiente">+1</span>
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>

                    <div class="flight-pricing">
                        <div class="price-tag">
                            <span class="label-from text-muted small">Total desde</span>
                            <div class="amount-group">
                                <span class="currency">MXN</span>
                                <span class="amount">$<?php echo number_format($precioVisual, 0); ?></span>
                            </div>
                            <span class="tax-note text-muted" style="font-size: 0.65rem;">
                                <?php echo $esRedondo ? 'Vuelo Redondo' : 'Vuelo Sencillo'; ?> / persona
                            </span>
                        </div>
                        
                        <form action="reserva.php" method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
                            <input type="hidden" name="vuelo_index" value="<?php echo $index; ?>">
                            <input type="hidden" name="tipo_trayecto" value="ida">
                            
                            <button type="submit" class="btn btn-primary btn-select">
                                Seleccionar <i class="fa-solid fa-arrow-right ms-1"></i>
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>

        <?php endif; ?>
    </div>
</div>

<?php require_once 'src/Vistas/footer.php'; ?>