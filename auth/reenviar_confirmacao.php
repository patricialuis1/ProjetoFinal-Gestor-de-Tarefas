<?php
require __DIR__ . '/../src/init.php';

$erro = '';
$mensagem = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pass = $_POST['password'] ?? '';

    $st = db()->prepare("SELECT id, nome, password_hash, email_confirmado FROM utilizadores WHERE email = :e");
    $st->execute([':e' => $email]);
    $u = $st->fetch();

    if (!$u || !password_verify($pass, $u['password_hash'])) {
        $erro = 'Email ou password incorretos.';
    } elseif ((int)$u['email_confirmado'] === 1) {
        $mensagem = 'Este email já está confirmado.';
    } else {
        $token = criar_token((int)$u['id'], 'confirmar_email', 24 * 60);
        $link = $GLOBALS['config']['site_url'] . '/auth/confirmar.php?token=' . urlencode($token);
        $enviado = enviarMail(
            $email,
            'Confirma o teu email',
            '<p>Olá ' . e($u['nome']) . ',</p>'
            . '<p>Confirma o teu email aqui: <a href="' . $link . '">' . $link . '</a></p>'
            . '<p>O link é válido durante 24 horas.</p>'
        );

        $mensagem = $enviado
            ? 'O email de confirmação foi enviado.'
            : 'Não foi possível enviar o email. Verifica a configuração SMTP ou tenta novamente.';
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head><meta charset="UTF-8"><title>Reenviar confirmação</title></head>
<body>
    <h1>Reenviar email de confirmação</h1>
    <?php if ($erro): ?><p style="color:red"><?= e($erro) ?></p><?php endif; ?>
    <?php if ($mensagem): ?><p><?= e($mensagem) ?></p><?php endif; ?>

    <form method="post">
        <?= csrf_campo() ?>
        <p><label>Email <input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required></label></p>
        <p><label>Password <input type="password" name="password" required></label></p>
        <button type="submit">Reenviar confirmação</button>
    </form>
    <p><a href="login.php">Voltar ao login</a></p>
</body>
</html>
