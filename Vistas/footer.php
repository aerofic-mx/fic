<?php 
// src/Vistas/footer.php
?>
    </main>

    <footer class="main-footer">
        <div class="container">
            <div class="footer-grid">
                
                <div class="footer-col">
                    <div class="footer-brand">
                        <i class="fa-solid fa-plane-up"></i> AeroFic
                    </div>
                    <p class="footer-desc">
                        Conectando destinos con la mejor experiencia de vuelo. 
                        Tecnología, seguridad y confort en cada milla.
                    </p>
                </div>

                <div class="footer-col">
                    <h4>Empresa</h4>
                    <ul class="footer-links">
                        <li><a href="<?php echo APP_URL; ?>/src/Vistas/paginas/nosotros.php">Acerca de nosotros</a></li>
                        <li><a href="#">Sostenibilidad</a></li>
                        <li><a href="#">Prensa</a></li>
                    </ul>
                </div>

                <div class="footer-col">
                    <h4>¿Necesitas Ayuda?</h4>
                    <ul class="footer-links">
                        <li><a href="<?php echo APP_URL; ?>/src/Vistas/paginas/ayuda.php">Centro de Ayuda</a></li>
                        <li><a href="<?php echo APP_URL; ?>/src/Vistas/paginas/contacto.php">Contáctanos</a></li>
                        <li><a href="#">Estado del Vuelo</a></li>
                    </ul>
                </div>

                <div class="footer-col">
                    <h4>Información Legal</h4>
                    <ul class="footer-links">
                        <li><a href="<?php echo APP_URL; ?>/src/Vistas/paginas/legal.php">Términos y Condiciones</a></li>
                        <li><a href="<?php echo APP_URL; ?>/src/Vistas/paginas/privacidad.php">Aviso de Privacidad</a></li>
                        <li><a href="#">Derechos del Pasajero</a></li>
                    </ul>
                </div>
            </div>

            <div class="footer-bottom">
                <p>&copy; <?php echo date("Y"); ?> AeroFic Airlines S.A. de C.V. Todos los derechos reservados.</p>
                <div class="social-links">
                    <a href="#"><i class="fa-brands fa-facebook"></i></a>
                    <a href="#"><i class="fa-brands fa-instagram"></i></a>
                    <a href="#"><i class="fa-brands fa-x-twitter"></i></a>
                    <a href="#"><i class="fa-brands fa-linkedin"></i></a>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://npmcdn.com/flatpickr/dist/l10n/es.js"></script>
    <script src="<?php echo APP_URL; ?>/public/js/main.js"></script>
</body>
</html>