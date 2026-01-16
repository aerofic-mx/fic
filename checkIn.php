<?php

require_once 'src/config.php';
require_once 'src/Vistas/header.php';

function fechaBonita($fechaSQL) {
    $timestamp = strtotime($fechaSQL);
    $meses = ['Jan'=>'Ene', 'Feb'=>'Feb', 'Mar'=>'Mar', 'Apr'=>'Abr', 'May'=>'May', 'Jun'=>'Jun', 'Jul'=>'Jul', 'Aug'=>'Ago', 'Sep'=>'Sep', 'Oct'=>'Oct', 'Nov'=>'Nov', 'Dec'=>'Dic'];
    
    $dia = date('d', $timestamp);
    $mesEng = date('M', $timestamp);
    $mesEsp = $meses[$mesEng] ?? $mesEng;
    $anio = date('Y', $timestamp);
    
    return "$dia $mesEsp, $anio";
}

// 1. OBTENER DATOS
$codigo = $_POST['codigo_reserva'] ?? $_GET['code'] ?? '';
$status = $_GET['status'] ?? '';

// 2. BUSCAR RESERVA
$reserva = null;
$mensajeSistema = '';

if ($codigo) {
    try {
        $sql = "SELECT r.*, v.numero_vuelo, v.hora_salida, a1.ciudad as origen, a2.ciudad as destino, a1.codigo_iata as origen_iata, a2.codigo_iata as destino_iata 
                FROM reservas r
                JOIN vuelos v ON r.id_vuelo_ida = v.id
                JOIN aeropuertos a1 ON v.aeropuerto_origen_id = a1.id
                JOIN aeropuertos a2 ON v.aeropuerto_destino_id = a2.id
                WHERE r.codigo_reserva = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$codigo]);
        $reserva = $stmt->fetch();

        if (!$reserva) {
            $mensajeSistema = "No encontramos ninguna reserva con el código: <strong>" . htmlspecialchars($codigo) . "</strong>";
        } else {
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
                                title: 'Acceso Restringido',
                                text: 'No tienes permiso para gestionar esta reserva porque no te pertenece.',
                                icon: 'warning',
                                confirmButtonText: 'Volver a Mis Viajes',
                                confirmButtonColor: '#0F172A',
                                background: '#fff',
                                allowOutsideClick: false,
                                allowEscapeKey: false
                            }).then((result) => {
                                if (result.isConfirmed) {
                                    window.location.href = 'index.php';
                                }
                            });
                        });
                    </script>
                </body>
                </html>
                <?php
                exit;
            }
        }
    } catch (Exception $e) {
        $mensajeSistema = "Error técnico al buscar la reserva.";
    }
} else {
    echo "<script>window.location.href='index.php';</script>";
    exit;
}

// 3. LÓGICA DE ACCIONES
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $reserva) {
    
    // A) CONFIRMAR CHECK-IN
    if (isset($_POST['confirmar_checkin'])) {
        try {
            $sqlUpd = "UPDATE reservas SET estado = 'confirmada', fecha_checkin = NOW() WHERE id = ?";
            $stmtUpd = $pdo->prepare($sqlUpd);
            $stmtUpd->execute([$reserva['id']]);
            echo "<script>window.location.href='checkIn.php?code=$codigo&status=checkin_ok';</script>";
            exit;
        } catch (Exception $e) {
            $mensajeSistema = "Error al realizar check-in.";
        }
    }

    // B) CANCELAR RESERVA
    if (isset($_POST['cancelar_reserva'])) {
        try {
            $pdo->beginTransaction();

            $sqlCancel = "UPDATE reservas SET estado = 'cancelada', fecha_checkin = NOW() WHERE id = ?";
            $stmtCancel = $pdo->prepare($sqlCancel);
            $stmtCancel->execute([$reserva['id']]);

            $sqlFree = "DELETE FROM asientos_reservados WHERE id_reserva = ?";
            $stmtFree = $pdo->prepare($sqlFree);
            $stmtFree->execute([$reserva['id']]);

            $pdo->commit();
            
            echo "<script>window.location.href='checkIn.php?code=$codigo&status=cancelled';</script>";
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            $mensajeSistema = "Error al cancelar la reserva.";
        }
    }
}
?>

<div class="main-content-wrapper">
    
    <?php if ($status === 'checkin_ok'): ?>
        <div class="toast-notification success animate-slide-down">
            <div class="toast-icon"><i class="fa-solid fa-check"></i></div>
            <div class="toast-content">
                <span class="toast-title">Check-in Completado</span>
                <span class="toast-desc">¡Estás listo para volar!</span>
            </div>
            <button class="toast-close" onclick="this.parentElement.style.display='none'"><i class="fa-solid fa-xmark"></i></button>
        </div>

    <?php elseif ($status === 'seats_updated'): ?>
        <div class="toast-notification info animate-slide-down">
            <div class="toast-icon"><i class="fa-solid fa-chair"></i></div>
            <div class="toast-content">
                <span class="toast-title">Asientos Actualizados</span>
                <span class="toast-desc">Tu nueva selección se guardó correctamente.</span>
            </div>
            <button class="toast-close" onclick="this.parentElement.style.display='none'"><i class="fa-solid fa-xmark"></i></button>
        </div>

    <?php elseif ($status === 'cancelled'): ?>
        <div class="toast-notification error animate-slide-down">
            <div class="toast-icon"><i class="fa-solid fa-ban"></i></div>
            <div class="toast-content">
                <span class="toast-title">Reserva Cancelada</span>
                <span class="toast-desc">Tu reserva ha sido cancelada.</span>
            </div>
            <button class="toast-close" onclick="this.parentElement.style.display='none'"><i class="fa-solid fa-xmark"></i></button>
        </div>
    <?php endif; ?>

    <?php if ($mensajeSistema): ?>
        <div class="error-banner">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <span><?php echo $mensajeSistema; ?></span>
            <a href="index.php">Volver al inicio</a>
        </div>
    <?php endif; ?>

    <?php if ($reserva): ?>
        
        <div class="booking-card">
            
            <div class="card-header-hero <?php echo ($reserva['estado'] === 'cancelada') ? 'cancelled-header' : ''; ?>">
                <div class="flight-identity">
                    <span class="airline-tag"><i class="fa-solid fa-plane-up"></i> AeroFic</span>
                    <span class="flight-number"><?php echo $reserva['numero_vuelo']; ?></span>
                </div>
                
                <div class="route-visualization">
                    <div class="city-point">
                        <span class="iata"><?php echo $reserva['origen_iata']; ?></span>
                        <span class="city"><?php echo $reserva['origen']; ?></span>
                    </div>
                    <div class="flight-path-graphic">
                        <div class="dot"></div>
                        <div class="line"></div>
                        <i class="fa-solid fa-plane"></i>
                        <div class="line"></div>
                        <div class="dot"></div>
                    </div>
                    <div class="city-point text-end">
                        <span class="iata"><?php echo $reserva['destino_iata']; ?></span>
                        <span class="city"><?php echo $reserva['destino']; ?></span>
                    </div>
                </div>

                <div class="flight-date-badge">
                    <i class="fa-regular fa-calendar"></i> <?php echo fechaBonita($reserva['hora_salida']); ?>
                    <span class="separator">•</span>
                    <i class="fa-regular fa-clock"></i> <?php echo date('H:i', strtotime($reserva['hora_salida'])); ?>
                </div>
            </div>

            <div class="card-body-content">
                
                <div class="info-grid-row">
                    <div class="info-box">
                        <label>CÓDIGO DE RESERVA</label>
                        <span class="pnr-text"><?php echo $reserva['codigo_reserva']; ?></span>
                    </div>
                    <div class="info-box text-end">
                        <label>ESTADO</label>
                        <?php if($reserva['estado'] === 'confirmada'): ?>
                            <span class="status-badge success"><i class="fa-solid fa-check-circle"></i> Confirmado</span>
                        <?php elseif($reserva['estado'] === 'cancelada'): ?>
                            <span class="status-badge danger"><i class="fa-solid fa-circle-xmark"></i> Cancelada</span>
                        <?php else: ?>
                            <span class="status-badge pending"><i class="fa-solid fa-clock"></i> Pendiente</span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="info-divider"></div>

                <div class="info-grid-row three-cols">
                    <div class="info-box">
                        <label>Pasajeros</label>
                        <span><?php echo $reserva['total_pasajeros']; ?></span>
                    </div>
                    <div class="info-box">
                        <label>Clase</label>
                        <span><?php echo ucfirst($reserva['clase']); ?></span>
                    </div>
                    <div class="info-box">
                        <label>Avión</label>
                        <span><?php echo $reserva['modelo_avion'] ?: 'Asignado'; ?></span>
                    </div>
                </div>

                <div class="actions-container">
                    
                    <?php if($reserva['estado'] === 'cancelada'): ?>
                        <div class="alert alert-danger text-center w-100 mb-0">
                            Esta reserva ha sido cancelada permanentemente.
                        </div>

                    <?php elseif($reserva['estado'] !== 'confirmada'): ?>
                        
                        <form id="form-checkin" method="POST" class="w-100 mb-3">
                            <input type="hidden" name="codigo_reserva" value="<?php echo $codigo; ?>">
                            <input type="hidden" name="confirmar_checkin" value="1">
                            
                            <button type="button" onclick="abrirModalConfirmacion()" class="btn-action primary">
                                Confirmar Check-in <i class="fa-solid fa-arrow-right"></i>
                            </button>
                        </form>

                        <form id="form-cancelar" method="POST" class="w-100">
                            <input type="hidden" name="codigo_reserva" value="<?php echo $codigo; ?>">
                            <input type="hidden" name="cancelar_reserva" value="1">
                            
                            <button type="button" onclick="abrirModalCancelacion()" class="btn-action danger-outline">
                                <i class="fa-solid fa-ban me-2"></i> Cancelar Reserva
                            </button>
                        </form>

                    <?php else: ?>
                        <a href="ticket.php?code=<?php echo $codigo; ?>" target="_blank" class="btn-action primary mb-2">
                            <i class="fa-solid fa-file-pdf"></i> Descargar Pases de Abordar
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="card-footer-link">
                <a href="index.php"><i class="fa-solid fa-angle-left"></i> Volver al inicio</a>
            </div>
        </div>

    <?php elseif (!$mensajeSistema): ?>
        <div class="empty-state">
            <div class="empty-icon"><i class="fa-solid fa-plane-slash"></i></div>
            <h3>No encontramos tu reserva</h3>
            <a href="index.php" class="btn-action secondary">Regresar</a>
        </div>
    <?php endif; ?>
</div>

<div id="modal-cancelar" class="modal-overlay" style="display: none;">
    <div class="modal-card bounce-in">
        <div class="modal-icon-danger">
            <i class="fa-solid fa-triangle-exclamation"></i>
        </div>
        <h3 class="modal-title">¿Cancelar Reserva?</h3>
        <p class="modal-desc">
            Esta acción es <strong>irreversible</strong>. Se liberarán tus asientos y no podrás recuperar este itinerario.
        </p>
        <div class="modal-actions">
            <button type="button" class="btn-modal secondary" onclick="cerrarModalCancelacion()">
                No, mantener
            </button>
            <button type="button" class="btn-modal danger" onclick="confirmarCancelacion()">
                Sí, cancelar
            </button>
        </div>
    </div>
</div>

<div id="modal-confirmar" class="modal-overlay" style="display: none;">
    <div class="modal-card bounce-in">
        <div class="modal-icon-success">
            <i class="fa-solid fa-check"></i>
        </div>
        <h3 class="modal-title">¿Confirmar Check-in?</h3>
        <p class="modal-desc">
            Estás a punto de confirmar tu asistencia. Se generarán tus pases de abordar inmediatamente.
        </p>
        <div class="modal-actions">
            <button type="button" class="btn-modal secondary" onclick="cerrarModalConfirmacion()">
                Cancelar
            </button>
            <button type="button" class="btn-modal primary" onclick="enviarConfirmacion()">
                Sí, confirmar
            </button>
        </div>
    </div>
</div>

<?php require_once 'src/Vistas/footer.php'; ?>