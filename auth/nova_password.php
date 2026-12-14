<?php
require __DIR__ . '/../src/init.php';

$token = $_GET['token'] ?? $_POST['token'] ?? '';
$erro = '';
$feito = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $pass = $_POST['password'] ?? '';

    if (strlen($pass) < 8) {
        $erro = 'A password tem de ter pelo menos 8 caracteres.';
    } else {
        // Gasta o token: só funciona uma vez e dentro da validade
        $uid = consumir_token($token, 'recuperar_pass');
        if ($uid) {
            $st = db()->prepare("UPDATE utilizadores SET password_hash = :p WHERE id = :id");
            $st->execute([':p' => password_hash($pass, PASSWORD_DEFAULT), ':id' => $uid]);
            $feito = true;
        } else {
            $erro = 'Link inválido ou expirado.';
        }
    }
}

$valido = $token !== '' && token_valido($token, 'recuperar_pass');
?>
<!DOCTYPE html>
<html lang="pt">
<head><meta charset="UTF-8"><title>Nova password</title></head>
<body>
    <h1>Nova password</h1>
    <?php if ($feito): ?>
        <p>Password alterada com sucesso.</p>
        <p><a href="login.php">Entrar</a></p>
    <?php elseif (!$valido && !$erro): ?>
        <p>Link inválido ou expirado.</p>
        <p><a href="recuperar.php">Pedir novo link</a></p>
    <?php else: ?>
        <?php if ($erro): ?><p style="color:red"><?= e($erro) ?></p><?php endif; ?>
        <?php if ($valido): ?>
        <form method="post">
            <?= csrf_campo() ?>
            <input type="hidden" name="token" value="<?= e($token) ?>">
            <p><label>Nova password <input type="password" name="password" required></label></p>
            <button type="submit">Guardar</button>
        </form>
        <?php else: ?>
            <p><a href="recuperar.php">Pedir novo link</a></p>
        <?php endif; ?>
    <?php endif; ?>
</body>
</html>