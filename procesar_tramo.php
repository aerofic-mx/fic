<?php
// procesar_tramo.php
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$fase = $_POST['fase_actual'];
$tipoViaje = $_POST['tipo_viaje'];
$asientos = $_POST['asientos_seleccionados']; // Array de asientos
$nombres = $_POST['nombres'] ?? [];
$apellidos = $_POST['apellidos'] ?? [];

// 1. GUARDAR DATOS DE PASAJEROS (Solo si venimos de la ida)
if ($fase === 'ida') {
    // Guardamos nombres y asientos de IDA
    foreach ($nombres as $i => $nombre) {
        $_SESSION['reserva_temp']['datos_pasajeros'][$i] = [
            'nombre' => $nombre,
            'apellido' => $apellidos[$i]
        ];
    }
    $_SESSION['reserva_temp']['asientos_ida'] = $asientos;
} else {
    // 2. GUARDAR ASIENTOS DE VUELTA (Si venimos del tramo 'vuelta')
    $_SESSION['reserva_temp']['asientos_vuelta'] = $asientos;
}

// 3. DECIDIR EL SIGUIENTE PASO
if ($fase === 'ida' && $tipoViaje === 'redondo') {
    // Redirigir al usuario a seleccionar asientos de VUELTA
    header('Location: pasajeros.php?tramo=vuelta');
    exit;
} else {
    // Si ya terminamos (era sencillo, o acabamos de hacer la vuelta) -> PAGO
    header('Location: pago.php');
    exit;
}
?>