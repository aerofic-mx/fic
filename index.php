<?php
// index.php
require_once 'src/config.php';
require_once 'src/Controladores/FlightController.php';

// Inicializar controlador para obtener la lista de aeropuertos
$flightController = new FlightController();
$airports = $flightController->getAllAirports();

require_once 'src/Vistas/header.php';
?>

<div class="hero-section">
    
    <div class="search-container emirates-style">
        
        <div class="tab-container">
            <button id="btnMostrarBuscar" class="tab-button active">
                <i class="fa-solid fa-plane-departure"></i> Buscar Vuelos
            </button>
            <button id="btnMostrarGestionar" class="tab-button">
                <i class="fa-solid fa-briefcase"></i> Mis Viajes
            </button>
        </div>

        <div id="seccionBuscar" class="tab-content">
            <h2 class="search-title">Reserva tu próximo viaje</h2>
            
            <form action="buscar.php" method="POST" class="flight-search-form" id="form-busqueda">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">

                <div class="trip-type-selector">
                    <label class="trip-option">
                        <input type="radio" name="tipo_vuelo" value="redondo" checked id="radioRedondo">
                        <span>Viaje Redondo</span>
                    </label>
                    <label class="trip-option">
                        <input type="radio" name="tipo_vuelo" value="sencillo" id="radioSencillo">
                        <span>Viaje Sencillo</span>
                    </label>
                </div>

                <div class="form-row">
                    <div class="form-group airport-selector-group">
                        <label class="input-label">Aeropuerto de salida</label>
                        <div class="input-wrapper">
                            <i class="fa-solid fa-plane-departure input-icon"></i>
                            <button type="button" class="input-like-button popover-trigger" data-target-popover="origen-popover">
                                <span id="origen-display-text" class="placeholder-text">Selecciona origen</span>
                            </button>
                            <input type="hidden" name="origen_id" id="origen_id" required>
                        </div>

                        <div id="origen-popover" class="popover-panel airport-popover">
                            <div class="popover-search">
                                <i class="fa-solid fa-magnifying-glass"></i>
                                <input type="text" class="airport-search-input" data-list-id="origen-list" placeholder="Buscar ciudad, país o código..." autocomplete="off">
                            </div>
                            <ul id="origen-list" class="airport-list">
                                <?php foreach ($airports as $a): ?>
                                    <li data-value="<?php echo $a['id']; ?>" 
                                        data-text="<?php echo htmlspecialchars($a['ciudad']) . " (" . $a['codigo_iata'] . ")"; ?>" 
                                        data-search="<?php echo strtolower($a['ciudad'] . ' ' . $a['codigo_iata'] . ' ' . $a['nombre']); ?>">
                                        <div class="airport-code"><?php echo $a['codigo_iata']; ?></div>
                                        <div class="airport-info">
                                            <strong><?php echo htmlspecialchars($a['ciudad']); ?></strong>
                                            <span><?php echo htmlspecialchars($a['nombre']); ?></span>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>

                    <div class="form-group airport-selector-group">
                        <label class="input-label">Aeropuerto de llegada</label>
                        <div class="input-wrapper">
                            <i class="fa-solid fa-plane-arrival input-icon"></i>
                            <button type="button" class="input-like-button popover-trigger" data-target-popover="destino-popover">
                                <span id="destino-display-text" class="placeholder-text">Selecciona destino</span>
                            </button>
                            <input type="hidden" name="destino_id" id="destino_id" required>
                        </div>

                        <div id="destino-popover" class="popover-panel airport-popover">
                            <div class="popover-search">
                                <i class="fa-solid fa-magnifying-glass"></i>
                                <input type="text" class="airport-search-input" data-list-id="destino-list" placeholder="Buscar ciudad, país o código..." autocomplete="off">
                            </div>
                            <ul id="destino-list" class="airport-list">
                                <?php foreach ($airports as $a): ?>
                                    <li data-value="<?php echo $a['id']; ?>" 
                                        data-text="<?php echo htmlspecialchars($a['ciudad']) . " (" . $a['codigo_iata'] . ")"; ?>" 
                                        data-search="<?php echo strtolower($a['ciudad'] . ' ' . $a['codigo_iata'] . ' ' . $a['nombre']); ?>">
                                        <div class="airport-code"><?php echo $a['codigo_iata']; ?></div>
                                        <div class="airport-info">
                                            <strong><?php echo htmlspecialchars($a['ciudad']); ?></strong>
                                            <span><?php echo htmlspecialchars($a['nombre']); ?></span>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="form-row second-row">
                    <div class="form-group date-group">
                        <label class="input-label">Fechas de viaje</label>
                        <div class="date-inputs-wrapper">
                            <div class="date-field">
                                <i class="fa-regular fa-calendar input-icon"></i>
                                <input type="text" id="fecha_salida" name="fecha_salida" class="input-transparent datepicker" placeholder="Ida" required autocomplete="off">
                            </div>
                            <div class="date-separator" id="separador_fecha"></div>
                            <div class="date-field" id="campo_fecha_regreso">
                                <input type="text" id="fecha_regreso" name="fecha_regreso" class="input-transparent datepicker" placeholder="Vuelta" autocomplete="off">
                            </div>
                        </div>
                    </div>

                    <div class="form-group passenger-group">
                        <label class="input-label">Pasajeros y Clase</label>
                        <div class="input-wrapper">
                            <i class="fa-solid fa-user-group input-icon"></i>
                            <button type="button" class="input-like-button popover-trigger" data-target-popover="passenger-popover">
                                <span id="passenger-display-text">1 Adulto, Turista</span>
                            </button>
                            
                            <input type="hidden" name="clase" id="input_clase" value="Turista">
                            <input type="hidden" name="adultos" id="input_adultos" value="1">
                            <input type="hidden" name="ninos" id="input_ninos" value="0">
                            <input type="hidden" name="bebes" id="input_bebes" value="0">
                            <input type="hidden" name="pasajeros" id="input_total_pasajeros" value="1">
                        </div>

                        <div id="passenger-popover" class="popover-panel passenger-popover">
                            <div class="popover-section-title">Clase de Cabina</div>
                            <div class="class-pills">
                                <label class="class-option active" onclick="seleccionarClase(this, 'Turista')">Turista</label>
                                <label class="class-option" onclick="seleccionarClase(this, 'Business')">Business</label>
                                <label class="class-option" onclick="seleccionarClase(this, 'Primera')">Primera</label>
                            </div>
                            
                            <hr class="popover-divider">
                            
                            <div class="stepper-row">
                                <div class="stepper-label">
                                    <strong>Adultos</strong>
                                    <span>18+ años</span>
                                </div>
                                <div class="stepper-controls">
                                    <button type="button" class="stepper-btn" onclick="updatePax('adultos', -1)">-</button>
                                    <span class="stepper-value" id="view_adultos">1</span>
                                    <button type="button" class="stepper-btn" onclick="updatePax('adultos', 1)">+</button>
                                </div>
                            </div>
                            <div class="stepper-row">
                                <div class="stepper-label">
                                    <strong>Niños</strong>
                                    <span>2 - 17 años</span>
                                </div>
                                <div class="stepper-controls">
                                    <button type="button" class="stepper-btn" onclick="updatePax('ninos', -1)">-</button>
                                    <span class="stepper-value" id="view_ninos">0</span>
                                    <button type="button" class="stepper-btn" onclick="updatePax('ninos', 1)">+</button>
                                </div>
                            </div>
                            <div class="stepper-row">
                                <div class="stepper-label">
                                    <strong>Bebés</strong>
                                    <span>0 - 24 meses</span>
                                </div>
                                <div class="stepper-controls">
                                    <button type="button" class="stepper-btn" onclick="updatePax('bebes', -1)">-</button>
                                    <span class="stepper-value" id="view_bebes">0</span>
                                    <button type="button" class="stepper-btn" onclick="updatePax('bebes', 1)">+</button>
                                </div>
                            </div>
                            
                            <p class="pax-warning" id="pax-warning-msg" style="display:none;"></p>
                            
                            <div class="popover-footer mt-1">
                                <button type="button" class="btn-popover-done" onclick="closeAllPopovers()">Listo</button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-search-flights">
                        Buscar Vuelos <i class="fa-solid fa-arrow-right"></i>
                    </button>
                </div>
            </form>
        </div>

        <div id="seccionGestionar" class="tab-content hidden">
            <h2 class="search-title">Gestiona tu reserva</h2>
            <form method="POST" class="gestion-form">
                <div class="form-row">
                    <div class="form-group">
                        <label class="input-label">Código de Reserva</label>
                        <div class="input-wrapper">
                            <i class="fa-solid fa-ticket input-icon"></i>
                            <input type="text" name="codigo_reserva" class="input-like-button" placeholder="Ej: AF-A1B2C3" required>
                        </div>
                    </div>
                </div>
                
                <div class="gestion-actions">
                    <button type="submit" formaction="checkIn.php" class="btn-search-flights btn-secondary">
                        <i class="fa-solid fa-check-to-slot me-2"></i> Ir al Check-in
                    </button>
                    
                    <button type="submit" formaction="cambiar_asientos.php" class="btn-search-flights btn-secondary">
                        <i class="fa-solid fa-chair me-2"></i> Cambiar Asientos
                    </button>
                </div>
            </form>
        </div>

    </div>
</div>

<?php require_once 'src/Vistas/footer.php'; ?>