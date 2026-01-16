<?php
// pago.php
require_once 'src/config.php';
require_once 'src/Vistas/header.php';

function fechaEs($fechaSQL) {
    $timestamp = strtotime($fechaSQL);
    $meses = ['Jan'=>'Ene', 'Feb'=>'Feb', 'Mar'=>'Mar', 'Apr'=>'Abr', 'May'=>'May', 'Jun'=>'Jun', 'Jul'=>'Jul', 'Aug'=>'Ago', 'Sep'=>'Sep', 'Oct'=>'Oct', 'Nov'=>'Nov', 'Dec'=>'Dic'];
    return date('d', $timestamp) . ' ' . ($meses[date('M', $timestamp)] ?? date('M', $timestamp)) . ' ' . date('Y', $timestamp);
}

// 1. VALIDACIÓN
if (!isset($_SESSION['reserva_temp']) || !isset($_SESSION['busqueda_actual'])) {
    echo "<script>window.location.href='index.php';</script>";
    exit;
}

// 2. RECUPERAR DATOS
$busqueda = $_SESSION['busqueda_actual'];
$reservaData = $_SESSION['reserva_temp']; 
$criterios = $busqueda['criterios'];

// --- VUELO DE IDA ---
$vueloIda = $busqueda['resultados_ida'][0];
$asientosIda = $reservaData['asientos_ida'];
$numPasajeros = count($asientosIda); 
if ($numPasajeros === 0) $numPasajeros = intval($criterios['pasajeros']);

// --- VUELO DE REGRESO ---
$vueloVuelta = null;
$esRedondo = ($criterios['tipo_vuelo'] === 'redondo');

if ($esRedondo) {
    if (isset($busqueda['resultados_vuelta']) && !empty($busqueda['resultados_vuelta'])) {
        $vueloVuelta = $busqueda['resultados_vuelta'][0];
    } else {
        $vueloVuelta = [
            'numero_vuelo' => 'AF' . (intval(substr($vueloIda['numero_vuelo'], 2)) + 1),
            'origen_iata' => $vueloIda['destino_iata'],
            'destino_iata' => $vueloIda['origen_iata'],
            'hora_salida' => date('Y-m-d H:i:s', strtotime($vueloIda['hora_llegada'] . ' +3 days')),
            'hora_llegada' => date('Y-m-d H:i:s', strtotime($vueloIda['hora_llegada'] . ' +3 days +2 hours')),
            'duracion' => $vueloIda['duracion'],
            'precio_base' => $vueloIda['precio_base'],
            'tua' => 500 
        ];
    }
}

// 3. DATOS FINANCIEROS
$precioTotalGlobal = floatval($reservaData['precio_acumulado']);
$nombreTarifa = $reservaData['tarifa_tipo'] ?? 'Standard';
$claseVuelo = $criterios['clase'] ?? 'Turista';

// A) TUA DINÁMICO
$tua_origen = floatval($vueloIda['tua'] ?? 550);
$tua_destino = 0;

if ($esRedondo) {
    $tua_destino = floatval($vueloVuelta['tua'] ?? 500);
}
$tuaUnitario = $tua_origen + $tua_destino;

// B) PRECIO BASE COMBINADO
$precioBaseCombinado = floatval($vueloIda['precio_base']);
if ($esRedondo && $vueloVuelta) {
    $precioBaseCombinado += floatval($vueloVuelta['precio_base']);
}

// C) CÁLCULO DE TARIFA EXTRA
$precioPorPersona = $precioTotalGlobal / $numPasajeros;
$costoTarifaExtra = $precioPorPersona - ($precioBaseCombinado + $tuaUnitario);

if($costoTarifaExtra < 0.01 && $costoTarifaExtra > -1) $costoTarifaExtra = 0;
?>

<div class="container my-5 pb-5">
    
    <h2 class="section-title text-center mb-5 pagar-titulo">Finalizar Compra</h2>

    <div class="payment-grid-layout">
        
        <div class="payment-column">
            
            <div class="card payment-card-rounded p-4 mb-4 shadow-sm border-primary-subtle">
                <div class="text-center mb-4">
                    <h4 class="mb-2 fw-bold text-dark"><i class="fa-solid fa-shield-halved text-primary"></i> Pago Seguro</h4>
                    <p class="text-muted small">Completa tu compra de forma segura con PayPal.</p>
                </div>

                <div id="paypal-button-container"></div>
                
                <div class="text-center mt-3">
                    <small class="text-muted text-xs">
                        <i class="fa-solid fa-lock"></i> Transacción encriptada SSL.
                    </small>
                </div>
            </div>

            <div class="card p-4 rounded-card border shadow-sm">
                <h5 class="mb-3 fw-bold text-dark fs-6">Detalle de Costos</h5>
                
                <div class="price-row d-flex justify-content-between mb-2 small">
                    <span class="text-muted">Vuelo Base (x<?php echo $numPasajeros; ?>)</span>
                    <span class="fw-bold">$<?php echo number_format($precioBaseCombinado * $numPasajeros); ?></span>
                </div>
                
                <div class="price-row d-flex justify-content-between mb-2 small">
                    <span class="text-muted">Tarifa <?php echo ucfirst($nombreTarifa); ?></span>
                    <span class="fw-bold">$<?php echo number_format($costoTarifaExtra * $numPasajeros); ?></span>
                </div>
                
                <div class="price-row d-flex justify-content-between mb-3 small">
                    <span class="text-muted">TUA (Impuestos)</span>
                    <span class="fw-bold">$<?php echo number_format($tuaUnitario * $numPasajeros); ?></span>
                </div>
                
                <div class="divider my-3 border-top"></div>
                
                <div class="price-row total d-flex justify-content-between align-items-center">
                    <span class="fw-bold text-dark">Total a Pagar</span>
                    <span class="text-primary fs-4 fw-bold">$<?php echo number_format($precioTotalGlobal); ?> <small class="fs-6 text-muted">MXN</small></span>
                </div>
            </div><br>

        </div>

        <div class="summary-column">
            
            <div class="card p-3 mb-3 flight-summary-mini rounded-card border shadow-sm">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="airline-brand text-primary fw-bold small text-uppercase">
                        <i class="fa-solid fa-plane-departure me-2"></i> Ida
                    </div>
                    <span class="badge bg-light text-dark border">Vuelo <?php echo $vueloIda['numero_vuelo']; ?></span>
                </div>
                
                <div class="route-visual-mini mb-3 d-flex align-items-center justify-content-between">
                    <div class="point text-center">
                        <span class="code d-block fw-bold fs-4 lh-1"><?php echo $vueloIda['origen_iata']; ?></span>
                        <small class="text-muted text-xs"><?php echo date('H:i', strtotime($vueloIda['hora_salida'])); ?></small>
                    </div>
                    
                    <div class="dotted-separator"></div>
                    
                    <div class="point text-center">
                        <span class="code d-block fw-bold fs-4 lh-1"><?php echo $vueloIda['destino_iata']; ?></span>
                        <small class="text-muted text-xs"><?php echo date('H:i', strtotime($vueloIda['hora_llegada'])); ?></small>
                    </div>
                </div>
                
                <div class="d-flex justify-content-between text-xs text-muted bg-light p-2 rounded">
                    <span><i class="fa-regular fa-calendar me-1"></i> <?php echo fechaEs($vueloIda['hora_salida']); ?></span>
                    <span><i class="fa-regular fa-clock me-1"></i> <?php echo $vueloIda['duracion']; ?></span>
                </div>
            </div>

            <?php if ($esRedondo && $vueloVuelta): ?>
            <div class="card p-3 mb-3 flight-summary-mini rounded-card border shadow-sm card-border-left-primary">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="airline-brand text-primary fw-bold small text-uppercase">
                        <i class="fa-solid fa-plane-arrival me-2"></i> Regreso
                    </div>
                    <span class="badge bg-light text-dark border">Vuelo <?php echo $vueloVuelta['numero_vuelo']; ?></span>
                </div>
                
                <div class="route-visual-mini mb-3 d-flex align-items-center justify-content-between">
                    <div class="point text-center">
                        <span class="code d-block fw-bold fs-4 lh-1"><?php echo $vueloVuelta['origen_iata']; ?></span>
                        <small class="text-muted text-xs"><?php echo date('H:i', strtotime($vueloVuelta['hora_salida'])); ?></small>
                    </div>
                    
                    <div class="dotted-separator"></div>
                    
                    <div class="point text-center">
                        <span class="code d-block fw-bold fs-4 lh-1"><?php echo $vueloVuelta['destino_iata']; ?></span>
                        <small class="text-muted text-xs"><?php echo date('H:i', strtotime($vueloVuelta['hora_llegada'])); ?></small>
                    </div>
                </div>
                
                <div class="d-flex justify-content-between text-xs text-muted bg-light p-2 rounded">
                    <span><i class="fa-regular fa-calendar me-1"></i> <?php echo fechaEs($vueloVuelta['hora_salida']); ?></span>
                    <span><i class="fa-regular fa-clock me-1"></i> <?php echo $vueloVuelta['duracion']; ?></span>
                </div>
            </div>
            <?php endif; ?>

            <div class="card p-3 bg-white border shadow-sm rounded-card">
                <div class="mb-3 border-bottom pb-2">
                    <h6 class="text-dark mb-0 fw-bold fs-6">Resumen Pasajeros</h6>
                </div>

                <div class="d-flex justify-content-between mb-2 small">
                    <div class="text-start">
                        <small class="text-muted d-block text-xs">TARIFA</small>
                        <span class="fw-bold text-dark"><?php echo ucfirst($nombreTarifa); ?></span>
                    </div>
                    <div class="text-end">
                        <small class="text-muted d-block text-xs">CLASE</small>
                        <span class="fw-bold text-dark"><?php echo ucfirst($claseVuelo); ?></span>
                    </div>
                </div>

                <div class="mb-3 small">
                    <small class="text-muted d-block text-xs">PASAJEROS</small>
                    <span class="fw-bold text-dark"><i class="fa-solid fa-user-group text-muted me-1"></i> <?php echo $numPasajeros; ?> Persona(s)</span>
                </div>

                <div class="mb-2">
                    <small class="text-muted d-block mb-1 text-xs fw-bold">ASIENTOS IDA</small>
                    <div class="d-flex flex-wrap gap-1">
                        <?php foreach($asientosIda as $asiento): ?>
                            <span class="badge bg-light text-dark border"><?php echo $asiento; ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>

                <?php if (!empty($reservaData['asientos_vuelta'])): ?>
                <div>
                    <small class="text-muted d-block mb-1 text-xs fw-bold">ASIENTOS REGRESO</small>
                    <div class="d-flex flex-wrap gap-1">
                        <?php foreach($reservaData['asientos_vuelta'] as $asiento): ?>
                            <span class="badge bg-light text-dark border"><?php echo $asiento; ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

        </div>
    </div>
</div>

<script src="https://www.paypal.com/sdk/js?client-id=sb&currency=MXN"></script>

<div id="payment-data" 
    data-total="<?php echo $precioTotalGlobal; ?>"
    data-flight="<?php echo $vueloIda['numero_vuelo'] . ($esRedondo ? '/' . $vueloVuelta['numero_vuelo'] : ''); ?>"
    style="display: none;"></div>

<?php require_once 'src/Vistas/footer.php'; ?>