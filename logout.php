<?php
// logout.php
require_once 'src/Controladores/AuthController.php';

$auth = new AuthController();
$auth->logout();

header("Location: auth.php");
exit;
?>