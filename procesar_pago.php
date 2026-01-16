<?php
// procesar_pago.php
require_once 'src/config.php';
require_once 'src/Servicios/PdfService.php';
require_once 'src/Servicios/EmailService.php';

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['reserva_activa_id'])) {
    header("Location: index.php");
    exit;
}

$reservaId = $_SESSION['reserva_activa_id'];
$userId = $_SESSION['user_id'];

try {
    $pdo->beginTransaction();

    // 1. Marcar reserva como Confirmada
    $stmt = $pdo->prepare("UPDATE reservas SET estado = 'confirmada' WHERE id = ?");
    $stmt->execute([$reservaId]);

    // 2. Obtener Datos Completos para el PDF
    // (Necesitamos info de usuario, vuelo y pasajeros)
    $stmtData = $pdo->prepare("
        SELECT r.clase, u.email, u.username, 
               v.numero_vuelo, v.hora_salida, 
               a1.codigo_iata as origen_iata, a2.codigo_iata as destino_iata
        FROM reservas r
        JOIN users u ON r.id_usuario = u.id
        JOIN vuelos v ON r.id_vuelo_ida = v.id
        JOIN aeropuertos a1 ON v.aeropuerto_origen_id = a1.id
        JOIN aeropuertos a2 ON v.aeropuerto_destino_id = a2.id
        WHERE r.id = ?
    ");
    $stmtData->execute([$reservaId]);
    $data = $stmtData->fetch();

    $stmtPax = $pdo->prepare("
        SELECT p.nombre, p.apellido, ar.numero_asiento 
        FROM pasajeros p
        JOIN asientos_reservados ar ON p.id = ar.id_pasajero
        WHERE p.id_reserva = ?
    ");
    $stmtPax->execute([$reservaId]);
    $pasajeros = $stmtPax->fetchAll();

    $pdo->commit();

    // 3. Generar PDF en Memoria
    $pdf = new PdfService();
    foreach ($pasajeros as $pax) {
        $pdf->addTicket($data, $pax['nombre'] . ' ' . $pax['apellido'], $pax['numero_asiento'], $data['clase']);
    }
    $pdfContent = $pdf->Output('S'); // 'S' devuelve el PDF como string binario

    // 4. Enviar Email
    $mailer = new EmailService();
    $fileName = 'Boleto_AeroFic_' . $reservaId . '.pdf';
    $mailer->sendTicket($data['email'], $data['username'], $pdfContent, $fileName);

    // 5. Redirigir a Confirmación
    unset($_SESSION['reserva_activa_id']); // Limpiar sesión
    header("Location: confirmacion.php?rid=$reservaId");
    exit;

} catch (Exception $e) {
    $pdo->rollBack();
    die("Error procesando el pago: " . $e->getMessage());
}
?>