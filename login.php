<?php
// login.php
require_once 'src/Controladores/AuthController.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $auth = new AuthController();
    $result = $auth->login($_POST);

    if ($result['success']) {
        header("Location: index.php");
        exit;
    } else {
        $error = urlencode($result['message']);
        header("Location: auth.php?error_login=$error");
        exit;
    }
}

header("Location: auth.php");
exit;
?>