<?php
session_start();
session_destroy();
echo "Sesión eliminada. <a href='index.php'>Volver al inicio</a>";
?>