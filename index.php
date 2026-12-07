<?php
require __DIR__ . '/src/init.php';
echo 'Ligação à BD: ' . (db()->query('SELECT 1')->fetchColumn() ? 'OK' : 'erro');