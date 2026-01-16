<?php
// confirmacion.php
require_once 'src/config.php';
require_once 'src/Vistas/header.php';

// Validar que venimos de un flujo correcto y que tenemos el CÓDIGO
if (!isset($_SESSION['busqueda_actual']) || !isset($_GET['code'])) {
    echo "<script>window.location.href='index.php';</script>";
    exit;
}

$busqueda = $_SESSION['busqueda_actual'];
$vuelo = $busqueda['resultados_ida'][0];

// 1. OBTENER DATOS REALES DE LA URL
// Este 'code' viene directamente de procesar_compra.php (Base de Datos)
$codigoReservacion = htmlspecialchars($_GET['code']);
$transactionID = isset($_GET['order']) ? htmlspecialchars($_GET['order']) : 'N/A';

// --- FUNCIÓN PARA FECHA EN ESPAÑOL ---
function fechaEspanol($fechaSQL) {
    $timestamp = strtotime($fechaSQL);
    $meses = ['Jan'=>'Ene', 'Feb'=>'Feb', 'Mar'=>'Mar', 'Apr'=>'Abr', 'May'=>'May', 'Jun'=>'Jun', 'Jul'=>'Jul', 'Aug'=>'Ago', 'Sep'=>'Sep', 'Oct'=>'Oct', 'Nov'=>'Nov', 'Dec'=>'Dic'];
    return date('d', $timestamp) . ' ' . ($meses[date('M', $timestamp)] ?? date('M', $timestamp)) . ' ' . date('Y', $timestamp);
}

$fechaVuelo = fechaEspanol($vuelo['hora_salida']);
?>

<div class="container my-5 confirmation-container">
    
    <div class="success-animation mb-4">
        <div class="checkmark-circle">
            <div class="background"></div>
            <div class="checkmark draw"></div>
        </div>
    </div>

    <h2 class="mb-3 text-primary fw-bold">¡Gracias por tu compra!</h2>
    <p class="thank-you-text">
        Tu pago ha sido procesado exitosamente.<br>Hemos enviado una copia de tu recibo a tu correo electrónico.
    </p>

    <div class="card p-4 mx-auto shadow-sm rounded-card card-success-border">
        <h4 class="mb-4">Tu reservación está lista</h4>
        
        <div class="row text-start mb-4">
            
            <div class="col-6 mb-3">
                <small class="text-muted d-block">CÓDIGO DE RESERVA</small>
                <span class="h3 fw-bold text-dark"><?php echo $codigoReservacion; ?></span>
            </div>

            <div class="col-6 mb-3">
                <small class="text-muted d-block">ID TRANSACCIÓN</small>
                <span class="text-dark fw-bold"><?php echo $transactionID; ?></span>
            </div>
            
            <div class="col-6">
                <small class="text-muted d-block">VUELO</small>
                <span class="fw-bold text-primary"> <?php echo $vuelo['numero_vuelo']; ?></span>
            </div>

            <div class="col-6">
                <small class="text-muted d-block">FECHA DE VUELO</small>
                <span class="fw-bold text-dark"><?php echo $fechaVuelo; ?></span>
            </div>
        </div>

        <div class="alert alert-light border d-flex align-items-center gap-3">
            <i class="fa-solid fa-ticket icon-ticket-large"></i>
            <div class="text-start">
                <strong>Descarga tus pases de abordar</strong>
                <p class="mb-0 text-xs text-muted">Utiliza el código de reserva <strong><?php echo $codigoReservacion; ?></strong> para gestionar tu viaje.</p>
            </div>
        </div>

        <div class="d-grid gap-3 mt-4">
            <a href="ticket.php?code=<?php echo $codigoReservacion; ?>" target="_blank" class="btn btn-primary btn-lg">
                <i class="fa-solid fa-file-pdf me-2"></i> Descargar Tickets (PDF)
            </a>
            
            <a href="index.php" class="btn btn-outline-secondary">
                <i class="fa-solid fa-house me-2"></i> Volver al inicio
            </a>
        </div>
    </div>
</div>

<?php require_once 'src/Vistas/footer.php'; ?>