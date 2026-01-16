<?php
// 1. ACTIVAR REPORTE DE ERRORES (Solo para arreglar el problema, luego lo quitamos)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// 2. VERIFICAR QUE EXISTAN LOS ARCHIVOS
$rutaControlador = __DIR__ . '/src/Controladores/AuthController.php';

if (!file_exists($rutaControlador)) {
    die("<h1>ERROR CRÍTICO:</h1> <p>No encuentro el archivo en: <strong>$rutaControlador</strong></p><p>Verifica que la carpeta 'src' y 'Controladores' existan y estén escritas exactamente así (respetando mayúsculas).</p>");
}

require_once $rutaControlador;

// 3. PROCESAR EL REGISTRO
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Verificar si la clase existe
    if (!class_exists('AuthController')) {
        die("<h1>ERROR:</h1> <p>El archivo se cargó, pero no encuentro la clase 'AuthController'. Revisa que en AuthController.php diga: <code>class AuthController {</code></p>");
    }

    $auth = new AuthController();
    $result = $auth->register($_POST);

    if ($result['success']) {
        // Éxito: Mandar al login
        header("Location: auth.php?status=registered");
        exit;
    } else {
        // Fallo: Mandar de vuelta al registro con el error
        $error = urlencode($result['message']);
        header("Location: auth.php?panel=register&error_register=$error");
        exit;
    }
}

// Si alguien entra directo a este archivo sin POST, lo sacamos
header("Location: auth.php");
exit;
?>