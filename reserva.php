<?php
// reserva.php
require_once 'src/config.php';
require_once 'src/Vistas/header.php';

// Validar acceso
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['vuelo_index'])) {
    echo "<script>window.location.href='index.php';</script>";
    exit;
}

// Función auxiliar para formatear fecha en español
function fechaEsCorto($fechaSQL) {
    $timestamp = strtotime($fechaSQL);
    $meses = ['Jan'=>'Ene', 'Feb'=>'Feb', 'Mar'=>'Mar', 'Apr'=>'Abr', 'May'=>'May', 'Jun'=>'Jun', 'Jul'=>'Jul', 'Aug'=>'Ago', 'Sep'=>'Sep', 'Oct'=>'Oct', 'Nov'=>'Nov', 'Dec'=>'Dic'];
    
    $dia = date('d', $timestamp);
    $mes = $meses[date('M', $timestamp)] ?? date('M', $timestamp);
    $hora = date('H:i', $timestamp);
    
    return "$dia $mes, $hora";
}

// Recuperar datos
$busqueda = $_SESSION['busqueda_actual'];
$indexVuelo = $_POST['vuelo_index'];

// === IMPORTANTE: Guardar índice para consistencia en pasajeros.php ===
$_SESSION['indice_vuelo_seleccionado'] = $indexVuelo;
// ===================================================================

$vueloIda = $busqueda['resultados_ida'][$indexVuelo];
$criterios = $busqueda['criterios'];
$numPasajeros = intval($criterios['pasajeros']);

// --- LÓGICA DE PRECIOS Y TUA ---

// 1. TUA (Tarifa de Uso de Aeropuerto)
$tua_origen = floatval($vueloIda['tua'] ?? 550);
$tua_destino = 0;

// 2. PRECIO BASE
$precio_base_ida = floatval($vueloIda['precio_base']);
$precio_base_combinado = $precio_base_ida;

if ($criterios['tipo_vuelo'] === 'redondo') {
    if (isset($busqueda['resultados_vuelta']) && !empty($busqueda['resultados_vuelta'])) {
        // Si hay vuelos de vuelta reales, tomamos el primero (o idealmente el usuario debería elegirlo antes)
        // Nota: En flujos avanzados, se elige ida y luego vuelta. Aquí asumimos auto-selección o simulación.
        $vueloVueltaTemp = $busqueda['resultados_vuelta'][0];
        $precio_base_vuelta = floatval($vueloVueltaTemp['precio_base']);
        $tua_destino = floatval($vueloVueltaTemp['tua'] ?? 500);
    } else {
        // Simulación básica si no hay vuelta generada aún
        $precio_base_vuelta = $precio_base_ida;
        $tua_destino = 500;
    }
    
    $precio_base_combinado += $precio_base_vuelta;
    $tua_total_unitario = $tua_origen + $tua_destino;
} else {
    $tua_total_unitario = $tua_origen;
}

// Tarifas
$tarifas = [
    'zero' => ['nombre' => 'Tarifa Zero', 'precio' => 0],
    'light' => ['nombre' => 'Tarifa Light', 'precio' => 650],
    'smart' => ['nombre' => 'Tarifa Smart', 'precio' => 1400]
];
?>

<div class="container my-4 mb-5">
    
    <div class="flight-detail-header mb-4">
        <h2 class="section-title">Tu Vuelo Seleccionado</h2>
        
        <div class="card flight-summary-card">
            <div class="summary-route">
                <div class="route-point">
                    <span class="city"><?php echo $vueloIda['origen_ciudad']; ?></span>
                    <span class="code"><?php echo $vueloIda['origen_iata']; ?></span>
                    <span class="date"><?php echo fechaEsCorto($vueloIda['hora_salida']); ?></span>
                </div>
                
                <div class="route-visual">
                    <span class="duration"><?php echo $vueloIda['duracion']; ?></span>
                    <div class="line-graphic">
                        <div class="dot"></div><div class="line"></div><i class="fa-solid fa-plane"></i><div class="line"></div><div class="dot"></div>
                    </div>
                    <span class="flight-num">
                        <?php echo ($criterios['tipo_vuelo'] === 'redondo') ? 'Viaje Redondo' : 'Vuelo Sencillo'; ?>
                    </span>
                </div>

                <div class="route-point text-right">
                    <span class="city"><?php echo $vueloIda['destino_ciudad']; ?></span>
                    <span class="code"><?php echo $vueloIda['destino_iata']; ?></span>
                    <span class="date"><?php echo fechaEsCorto($vueloIda['hora_llegada']); ?></span>
                </div>
            </div>
            
            <div class="tua-info-badge">
                <i class="fa-solid fa-circle-info"></i> 
                TUA Total (Impuestos): <strong>$<?php echo number_format($tua_total_unitario); ?> MXN</strong> por pasajero.
            </div>
        </div>
    </div>

    <h3 class="section-title text-center mb-3">Elige tu experiencia de viaje</h3>
    
    <div class="fares-container">
        <div class="fare-card" id="card-zero">
            <div class="fare-header zero">
                <h4>Tarifa Zero</h4>
                <div class="price">Included</div>
            </div>
            <div class="fare-body">
                <p class="fare-desc">Ideal para viajes relámpago.</p>
                <ul class="benefits-list">
                    <li><i class="fa-solid fa-check"></i> 1 Artículo Personal</li>
                    <li class="disabled"><i class="fa-solid fa-xmark"></i> Equipaje de Mano</li>
                    <li class="disabled"><i class="fa-solid fa-xmark"></i> Equipaje Documentado</li>
                </ul>
                <button class="btn btn-outline btn-select-fare" 
                    data-type="zero" data-price="0" data-name="Tarifa Zero">Seleccionar</button>
            </div>
        </div>

        <div class="fare-card recommended" id="card-light">
            <div class="badge-rec">Más Vendida</div>
            <div class="fare-header light">
                <h4>Tarifa Light</h4>
                <div class="price">+$<?php echo number_format($tarifas['light']['precio']); ?> <small>MXN</small></div>
            </div>
            <div class="fare-body">
                <p class="fare-desc">El equilibrio perfecto.</p>
                <ul class="benefits-list">
                    <li><i class="fa-solid fa-check"></i> 1 Artículo Personal</li>
                    <li><i class="fa-solid fa-check"></i> 1 Equipaje de Mano (10kg)</li>
                    <li class="disabled"><i class="fa-solid fa-xmark"></i> Equipaje Documentado</li>
                </ul>
                <button class="btn btn-primary btn-select-fare" 
                    data-type="light" data-price="<?php echo $tarifas['light']['precio']; ?>" data-name="Tarifa Light">Seleccionar</button>
            </div>
        </div>

        <div class="fare-card" id="card-smart">
            <div class="fare-header smart">
                <h4>Tarifa Smart</h4>
                <div class="price">+$<?php echo number_format($tarifas['smart']['precio']); ?> <small>MXN</small></div>
            </div>
            <div class="fare-body">
                <p class="fare-desc">Viaja sin preocupaciones.</p>
                <ul class="benefits-list">
                    <li><i class="fa-solid fa-check"></i> 1 Artículo Personal</li>
                    <li><i class="fa-solid fa-check"></i> 1 Equipaje de Mano (10kg)</li>
                    <li><i class="fa-solid fa-check"></i> 1 Maleta Documentada (25kg)</li>
                </ul>
                <button class="btn btn-outline btn-select-fare" 
                    data-type="smart" data-price="<?php echo $tarifas['smart']['precio']; ?>" data-name="Tarifa Smart">Seleccionar</button>
            </div>
        </div>
    </div>

</div>

<div id="selection-summary-bar" class="selection-bar">
    <div class="container bar-content">
        <div class="bar-info">
            <span class="label-fare" id="display-fare-name">Tarifa Seleccionada</span>
            <div class="breakdown">
                <span>Vuelo: $<?php echo number_format($precio_base_combinado); ?></span> + 
                <span id="display-upgrade">Tarifa: $0</span> + 
                <span>TUA: $<?php echo number_format($tua_total_unitario); ?></span>
                <span class="text-muted text-small">(x<?php echo $numPasajeros; ?> pax)</span>
            </div>
        </div>
        
        <div class="bar-total">
            <div class="total-price">
                <small>Total Final</small>
                <span id="display-total-final">$0 MXN</span>
            </div>
            
            <form action="pasajeros.php" method="POST">
                <input type="hidden" name="tarifa_seleccionada" id="input_tarifa_tipo">
                <input type="hidden" name="precio_final" id="input_precio_final">
                <button type="submit" class="btn btn-primary btn-lg">Continuar <i class="fa-solid fa-arrow-right"></i></button>
            </form>
        </div>
    </div>
</div>

<div id="booking-config" class="config-data"
    data-pax="<?php echo $numPasajeros; ?>"
    data-base="<?php echo $precio_base_combinado; ?>"
    data-tua="<?php echo $tua_total_unitario; ?>">
</div>

<?php require_once 'src/Vistas/footer.php'; ?>