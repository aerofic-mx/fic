<?php

require_once 'db.php';
header("Content-Type: application/json; charset=UTF-8");

$input = json_decode(file_get_contents("php://input"), true);
$action = $input['action'] ?? ''; // 'confirm' o 'cancel'
$idReserva = $input['id_reserva'] ?? 0;
$userId = $input['user_id'] ?? 0;

if (!$idReserva || !$userId || !$action) {
    echo json_encode(["status" => "error", "message" => "Datos incompletos"]);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT id, estado FROM reservas WHERE id = ? AND id_usuario = ?");
    $stmt->execute([$idReserva, $userId]);
    $reserva = $stmt->fetch();

    if (!$reserva) {
        echo json_encode(["status" => "error", "message" => "Reserva no encontrada o no autorizada"]);
        exit;
    }

    if ($action === 'confirm') {
        if ($reserva['estado'] === 'cancelada') throw new Exception("No puedes confirmar una reserva cancelada");
        
        $sql = "UPDATE reservas SET estado = 'confirmada', fecha_checkin = NOW() WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$idReserva]);
        
        echo json_encode(["status" => "success", "message" => "Check-in realizado con éxito", "nuevo_estado" => "confirmada"]);

    } elseif ($action === 'cancel') {
        if ($reserva['estado'] === 'cancelada') throw new Exception("La reserva ya está cancelada");

        $pdo->beginTransaction();
        
        // Cancelar reserva
        $sql = "UPDATE reservas SET estado = 'cancelada' WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$idReserva]);

        // Liberar asientos
        $sqlFree = "DELETE FROM asientos_reservados WHERE id_reserva = ?";
        $stmtFree = $pdo->prepare($sqlFree);
        $stmtFree->execute([$idReserva]);
        
        $pdo->commit();
        echo json_encode(["status" => "success", "message" => "Reserva cancelada correctamente", "nuevo_estado" => "cancelada"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Acción no válida"]);
    }

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>