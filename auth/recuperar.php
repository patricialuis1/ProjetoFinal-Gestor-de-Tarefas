<?php
require __DIR__ . '/../src/init.php';

$erro = '';
$enviado = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $email = strtolower(trim($_POST['email'] ?? ''));

    if (demasiadas_tentativas($email, 'recuperar')) {
        $erro = 'Demasiados pedidos. Tenta novamente dentro de 15 minutos.';
    } else {
        registar_tentativa($email, 'recuperar');

        $st = db()->prepare("SELECT id, nome FROM utilizadores WHERE email = :e");
        $st->execute([':e' => $email]);
        $u = $st->fetch();

        if ($u) {
            $token = criar_token((int)$u['id'], 'recuperar_pass', 30);
            $link = $GLOBALS['config']['site_url'] . '/auth/nova_password.php?token=' . $token;
            enviarMail($email, 'Recuperar password',
                '<p>Olá ' . e($u['nome']) . ',</p>'
              . '<p>Para definires uma nova password: <a href="' . $link . '">' . $link . '</a></p>'
              . '<p>O link é válido durante 30 minutos e só pode ser usado uma vez.</p>');
        }
        // Mesma mensagem exista ou não o email
        $enviado = true;
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head><meta charset="UTF-8"><title>Recuperar password</title></head>
<body>
    <h1>Recuperar password</h1>
    <?php if ($enviado): ?>
        <p>Se o email existir, enviámos um link para definires uma nova password.</p>
    <?php else: ?>
        <?php if ($erro): ?><p style="color:red"><?= e($erro) ?></p><?php endif; ?>
        <form method="post">
            <?= csrf_campo() ?>
            <p><label>Email <input type="email" name="email" required></label></p>
            <button type="submit">Enviar link</button>
        </form>
    <?php endif; ?>
    <p><a href="login.php">Voltar ao login</a></p>
</body>
</html>