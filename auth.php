<?php
// auth.php
require_once 'src/config.php';

// Guardia de autenticación: Redirigir si ya ha iniciado sesión
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// Generar token CSRF (Cross-Site Request Forgery (Falsificación de Petición en Sitios Cruzados)) si no existe
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Determinar el panel activo según los parámetros de URL
$activePanel = (isset($_GET['panel']) && $_GET['panel'] === 'register') ? 'right-panel-active' : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso | AeroFic</title>
    <link rel="stylesheet" href="public/css/auth.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="icon" type="image/png" href="public/images/logo.png">
</head>
<body class="auth-body">

    <div class="container <?php echo $activePanel; ?>" id="container">
        
        <div class="form-container sign-up-container">
            <form action="register.php" method="POST">
                <h1>Crear Cuenta</h1>
                
                <?php if (isset($_GET['error_register'])): ?>
                    <p class="form-error"><?php echo htmlspecialchars($_GET['error_register']); ?></p>
                <?php endif; ?>

                <span>Usa tu correo electrónico para registrarte</span>
                
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                
                <input type="text" name="username" placeholder="Usuario" required autocomplete="username" />
                <input type="email" name="email" placeholder="Email" required autocomplete="email" />
                <input type="password" name="password" placeholder="Contraseña (Mín. 8 chars)" required autocomplete="new-password" />
                
                <button type="submit">Registrarse</button>
            </form>
        </div>

        <div class="form-container sign-in-container">
            <form action="login.php" method="POST">
                <h1>Iniciar Sesión</h1>
                
                <?php if (isset($_GET['error_login'])): ?>
                    <p class="form-error"><?php echo htmlspecialchars($_GET['error_login']); ?></p>
                <?php endif; ?>

                <?php if (isset($_GET['status']) && $_GET['status'] === 'registered'): ?>
                    <p class="form-success" style="color: green; font-weight: bold; margin-bottom: 10px;">
                        ¡Registro exitoso! Por favor inicia sesión.
                    </p>
                <?php endif; ?>

                <span>Usa tu cuenta AeroFic</span>
                
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                
                <input type="email" name="email" placeholder="Email" required autocomplete="username" />
                <input type="password" name="password" placeholder="Contraseña" required autocomplete="current-password" />
                
                <a href="#">¿Olvidaste tu contraseña?</a>
                <button type="submit">Iniciar Sesión</button>
            </form>
        </div>

        <div class="overlay-container">
            <div class="overlay">
                <div class="overlay-panel overlay-left">
                    <h1>¡Bienvenid@ de nuevo!</h1>
                    <p>Para mantenerte conectado con nosotros, inicia sesión y continúa tu experiencia.</p>
                    <button class="ghost" id="signIn">Iniciar Sesión</button>
                </div>
                <div class="overlay-panel overlay-right">
                    <h1>¡Hola, viajer@!</h1>
                    <p>Regístrate y comienza a disfrutar de tu viaje con nosotros.</p>
                    <button class="ghost" id="signUp">Registrarse</button>
                </div>
            </div>
        </div>
    </div>

    <script src="public/js/auth.js"></script>
</body>
</html>