<?php
require __DIR__ . '/src/init.php';
$u = exigir_login();
?>
<!DOCTYPE html>
<html lang="pt">
<head><meta charset="UTF-8"><title>Painel</title></head>
<body>
    <h1>Olá, <?= e($u['nome']) ?>!</h1>
    <form method="post" action="/auth/logout.php">
        <?= csrf_campo() ?>
        <button type="submit">Sair</button>
    </form>
</body>
</html>