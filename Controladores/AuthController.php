<?php
// src/Controladores/AuthController.php

require_once __DIR__ . '/../config.php';

/**
 * Clase AuthController
 * Gestiona la autenticación, registro y sesiones de usuario.
 */
class AuthController {
    
    private $pdo;

    public function __construct() {
        $this->pdo = Database::connect();
    }

    /**
     * Registra un nuevo usuario en el sistema.
     * * @param array $data Datos del formulario: 'username', 'email', 'password', 'csrf_token'
     * @return array ['success' => bool, 'message' => string]
     */
    public function register($data) {
        // 1. Validación CSRF
        if (!$this->validateCSRF($data['csrf_token'] ?? '')) {
            return ['success' => false, 'message' => 'Token de seguridad inválido. Recargue la página.'];
        }

        $username = trim($data['username']);
        $email = trim($data['email']);
        $password = $data['password'];

        // 2. Validación de Inputs
        if (empty($username) || empty($email) || empty($password)) {
            return ['success' => false, 'message' => 'Todos los campos son obligatorios.'];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Formato de correo electrónico inválido.'];
        }

        if (strlen($password) < 8) {
            return ['success' => false, 'message' => 'La contraseña debe tener al menos 8 caracteres.'];
        }

        // 3. Verificar Disponibilidad
        if ($this->userExists($username, $email)) {
            return ['success' => false, 'message' => 'El usuario o correo electrónico ya están registrados.'];
        }

        // 4. Hashear contraseña (Bcrypt)
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        try {
            $stmt = $this->pdo->prepare("INSERT INTO users (username, email, password_hash) VALUES (:user, :email, :pass)");
            $stmt->execute([
                'user' => $username,
                'email' => $email,
                'pass' => $passwordHash
            ]);

            return ['success' => true, 'message' => 'Registro exitoso.'];

        } catch (PDOException $e) {
            error_log("Error en Registro: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error interno del servidor.'];
        }
    }

    /**
     * Autentica a un usuario existente.
     * * @param array $data Datos: 'email', 'password', 'csrf_token'
     * @return array ['success' => bool, 'message' => string]
     */
    public function login($data) {
        // Validación CSRF
        if (!$this->validateCSRF($data['csrf_token'] ?? '')) {
            return ['success' => false, 'message' => 'Token de seguridad inválido.'];
        }

        $email = trim($data['email']);
        $password = $data['password'];

        try {
            $stmt = $this->pdo->prepare("SELECT id, username, password_hash FROM users WHERE email = :email");
            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                // Prevenir fijación de sesión
                session_regenerate_id(true);

                // Establecer datos de sesión
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR']; // Medida de seguridad extra
                
                return ['success' => true, 'message' => 'Inicio de sesión correcto.'];
            }

            return ['success' => false, 'message' => 'Credenciales incorrectas.'];

        } catch (PDOException $e) {
            error_log("Error en Login: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error de conexión.'];
        }
    }

    /**
     * Cierra la sesión actual y destruye cookies.
     */
    public function logout() {
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        session_destroy();
    }

    /**
     * Helper: Valida el token CSRF contra la sesión.
     */
    private function validateCSRF($token) {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Helper: Verifica si el usuario ya existe en la BD.
     */
    private function userExists($username, $email) {
        $stmt = $this->pdo->prepare("SELECT id FROM users WHERE username = :user OR email = :email");
        $stmt->execute(['user' => $username, 'email' => $email]);
        return $stmt->rowCount() > 0;
    }
}
?>