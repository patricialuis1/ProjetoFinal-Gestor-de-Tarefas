<?php
require __DIR__ . '/../src/init.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $_SESSION = [];
    session_destroy();
}
header('Location: login.php');
exit;