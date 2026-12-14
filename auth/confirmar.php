<?php
require __DIR__ . '/../src/init.php';

$token = $_GET['token'] ?? '';
$uid = $token !== '' ? consumir_token($token, 'confirmar_email') : null;

if ($uid) {
    $st = db()->prepare("UPDATE utilizadores SET email_confirmado = 1 WHERE id = :id");
    $st->execute([':id' => $uid]);
}
?>
<!DOCTYPE html>
<html lang="pt">
<head><meta charset="UTF-8"><title>Confirmar email</title></head>
<body>
<?php if ($uid): ?>
    <h1>Email confirmado!</h1>
    <p><a href="login.php">Entrar</a></p>
<?php else: ?>
    <h1>Link inválido ou expirado</h1>
    <p><a href="registo.php">Voltar ao registo</a></p>
<?php endif; ?>
</body>
</html>