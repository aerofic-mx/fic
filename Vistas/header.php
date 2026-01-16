<?php if (session_status() === PHP_SESSION_NONE) session_start(); require_once __DIR__ . '/../config.php'; ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AeroFic | Viaja sin límites</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    
    <link rel="stylesheet" href="<?php echo APP_URL; ?>/public/css/style.css">
    <link rel="icon" type="image/png" href="<?php echo APP_URL; ?>/public/images/logo.png">
</head>
<body>
    <header class="main-header">
        <div class="header-container container">
            
            <a href="<?php echo APP_URL; ?>/index.php" class="brand-logo">
                <img src="<?php echo APP_URL; ?>/public/images/logo.png" alt="AeroFic Logo" class="nav-logo-img"> 
                AeroFic
            </a>

            <button class="mobile-toggle" id="mobile-btn">
                <i class="fa-solid fa-bars"></i>
            </button>

            <nav class="nav-menu" id="nav-menu">
                <a href="<?php echo APP_URL; ?>/index.php" class="nav-link">Reservar</a>
                <a href="<?php echo APP_URL; ?>/gestionar.php" class="nav-link">Mis Viajes</a>
                <a href="<?php echo APP_URL; ?>/src/Vistas/paginas/ayuda.php" class="nav-link">Ayuda</a>

                <?php if (isset($_SESSION['user_id'])): ?>
                    <div class="user-menu">
                        <span class="user-name">
                            <i class="fa-regular fa-user"></i> <?php echo htmlspecialchars($_SESSION['username']); ?>
                        </span>
                        <a href="<?php echo APP_URL; ?>/logout.php" class="btn-logout" title="Cerrar Sesión">
                            <i class="fa-solid fa-arrow-right-from-bracket"></i>
                        </a>
                    </div>
                <?php else: ?>
                    <div class="auth-buttons">
                        <a href="<?php echo APP_URL; ?>/auth.php" class="nav-link">Ingresar</a>
                        <a href="<?php echo APP_URL; ?>/auth.php?panel=register" class="btn btn-primary btn-sm">Registrarse</a>
                    </div>
                <?php endif; ?>
            </nav>
            
        </div>
    </header>
    
    <main>