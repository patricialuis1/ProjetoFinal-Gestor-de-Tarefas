<?php
ini_set('display_errors', '1');
error_reporting(E_ALL);
date_default_timezone_set('Europe/Lisbon');
$GLOBALS['config'] = require __DIR__ . '/../config.php';

session_start();

require __DIR__ . '/db.php';
require __DIR__ . '/csrf.php';
require __DIR__ . '/mail.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/grupos.php';
require_once __DIR__ . '/notificacoes.php';
require_once __DIR__ . '/tarefas.php';
require_once __DIR__ . '/comentarios.php';
require_once __DIR__ . '/layout.php';

function e(?string $t): string {
    return htmlspecialchars($t ?? '', ENT_QUOTES, 'UTF-8');
}