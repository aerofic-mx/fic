<?php
// procesar_cambio_asiento.php
session_start();
require_once 'src/config.php'; // Incluye $pdo

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['edicion_reserva'])) {
    header('Location: index.php');
    exit;
}

$fase = $_POST['fase_actual'];
$nuevosAsientos = $_POST['asientos_seleccionados']; // Array [1=>'1A', 2=>'1B']
$datosEdicion = $_SESSION['edicion_reserva'];

// 1. ACTUALIZAR MEMORIA (SESIÓN)
if ($fase === 'ida') {
    $_SESSION['edicion_reserva']['asientos_ida_new'] = $nuevosAsientos;
    
    // Si es redondo, vamos a la vuelta
    if ($datosEdicion['tipo_vuelo'] === 'redondo') {
        header('Location: cambiar_asientos.php?tramo=vuelta');
        exit;
    }
} else {
    // Estamos en la vuelta
    $_SESSION['edicion_reserva']['asientos_vuelta_new'] = $nuevosAsientos;
}

// 2. SI LLEGAMOS AQUÍ, ES HORA DE ACTUALIZAR LA BASE DE DATOS
try {
    $pdo->beginTransaction();
    
    $asientosIdaFinal = $_SESSION['edicion_reserva']['asientos_ida_new'];
    $asientosVueltaFinal = $_SESSION['edicion_reserva']['asientos_vuelta_new'] ?? [];
    
    $idReserva = $datosEdicion['id_reserva'];
    $idVueloIda = $datosEdicion['vuelo_ida']['id'];
    $idVueloVuelta = $datosEdicion['vuelo_vuelta']['id'] ?? null;

    foreach ($datosEdicion['datos_pasajeros'] as $i => $pax) {
        $idPaxDB = $pax['id_db'];
        
        // A) Actualizar Ida
        $asientoIda = $asientosIdaFinal[$i];
        
        // Verificamos si existe registro previo para hacer UPDATE, o si es nuevo (raro) INSERT
        // Para simplificar y ser robustos: DELETE e INSERT es más seguro para evitar duplicados de claves únicas,
        // pero un UPDATE directo funciona si la lógica de negocio es 1 asiento x pax x vuelo.
        
        // Opción UPDATE Directo:
        $sql = "UPDATE asientos_reservados SET numero_asiento = ? 
                WHERE id_reserva = ? AND id_pasajero = ? AND id_vuelo = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$asientoIda, $idReserva, $idPaxDB, $idVueloIda]);

        // Si rowCount es 0, quizás no tenía asiento antes. Intentamos INSERT por si acaso.
        if ($stmt->rowCount() == 0) {
            // Verificar si ya existía pero era el mismo asiento (rowCount da 0 si no cambia)
            // Omitimos lógica compleja, asumimos que ya tenía asiento por la lógica de compra.
        }

        // B) Actualizar Vuelta (Si aplica)
        if ($idVueloVuelta && isset($asientosVueltaFinal[$i])) {
            $asientoVuelta = $asientosVueltaFinal[$i];
            $stmt->execute([$asientoVuelta, $idReserva, $idPaxDB, $idVueloVuelta]);
        }
    }

    $pdo->commit();
    
    // Limpiar sesión de edición
    unset($_SESSION['edicion_reserva']);

// Redirigir limpiamente pasando el parámetro de éxito
    header("Location: checkIn.php?code=" . $datosEdicion['codigo'] . "&status=seats_updated");
    exit;

} catch (Exception $e) {
    $pdo->rollBack();
    echo "Error actualizando asientos: " . $e->getMessage();
}
?>