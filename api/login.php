<?php
require_once 'db.php';

// Leer JSON de entrada
$data = json_decode(file_get_contents("php://input"));

// Validar datod
if(empty($data->email) || empty($data->password)) {
    echo json_encode(["status" => "error", "message" => "Ingrese email y contraseña"]);
    exit;
}

$email = trim($data->email);
$password = trim($data->password);

try {
    // Buscar usuario por email
    $stmt = $pdo->prepare("SELECT id, username, email, password_hash FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if($user) {
        //  Verificar contraseña con password_verify
        if(password_verify($password, $user['password_hash'])) {
            echo json_encode([
                "status" => "success",
                "message" => "Login correcto",
                "data" => [
                    "id" => $user['id'],
                    "username" => $user['username'],
                    "email" => $user['email']
                ]
            ]);
        } else {
            echo json_encode(["status" => "error", "message" => "Contraseña incorrecta"]);
        }
    } else {
        echo json_encode(["status" => "error", "message" => "Usuario no encontrado"]);
    }

} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => "Error del servidor: " . $e->getMessage()]);
}
?>