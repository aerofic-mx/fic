<?php
require_once 'db.php';

// Leer el JSON que enviará la movil
$data = json_decode(file_get_contents("php://input"));

// Validar que lleguen los datos
if(empty($data->username) || empty($data->email) || empty($data->password)) {
    echo json_encode(["status" => "error", "message" => "Faltan datos (username, email, password)"]);
    exit;
}

$username = trim($data->username);
$email    = trim($data->email);
$password = trim($data->password);

try {
    // Verificando si el usuario o email ya existen
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
    $stmt->execute([$email, $username]);
    
    if($stmt->rowCount() > 0) {
        echo json_encode(["status" => "error", "message" => "El usuario o correo ya están registrados."]);
        exit;
    }

    // Encriptar contraseña
    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    $sql = "INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)";
    $stmtInsert = $pdo->prepare($sql);
    
    if($stmtInsert->execute([$username, $email, $password_hash])) {
        echo json_encode([
            "status" => "success", 
            "message" => "Usuario registrado correctamente"
        ]);
    } else {
        echo json_encode(["status" => "error", "message" => "No se pudo registrar el usuario."]);
    }

} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => "Error del servidor: " . $e->getMessage()]);
}
?>