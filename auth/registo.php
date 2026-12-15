<?php
require __DIR__ . '/../src/init.php';

$erros = [];
$enviado = false;
$erroEmail = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $nome  = trim($_POST['nome'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pass  = $_POST['password'] ?? '';

    if ($nome === '') $erros[] = 'Indica o teu nome.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $erros[] = 'Email inválido.';
    if (strlen($pass) < 8) $erros[] = 'A password tem de ter pelo menos 8 caracteres.';

    if (!$erros) {
        $st = db()->prepare("SELECT id FROM utilizadores WHERE email = :e");
        $st->execute([':e' => $email]);

        if (!$st->fetch()) {
            $st = db()->prepare("INSERT INTO utilizadores (nome, email, password_hash)
                VALUES (:n, :e, :p)");
            $st->execute([':n' => $nome, ':e' => $email,
                          ':p' => password_hash($pass, PASSWORD_DEFAULT)]);
            $uid = (int)db()->lastInsertId();

            $token = criar_token($uid, 'confirmar_email', 24 * 60);
            $link = $GLOBALS['config']['site_url'] . '/auth/confirmar.php?token=' . $token;
            $erroEmail = !enviarMail($email, 'Confirma o teu email',
                '<p>Olá ' . e($nome) . ',</p>'
              . '<p>Confirma o teu email aqui: <a href="' . $link . '">' . $link . '</a></p>'
              . '<p>O link é válido durante 24 horas.</p>');
        }
        // Mensagem igual exista ou não o email (não revela quem tem conta)
        $enviado = true;
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head><meta charset="UTF-8"><title>Registo</title></head>
<body>
    <h1>Criar conta</h1>

    <?php if ($enviado): ?>
        <?php if ($erroEmail): ?>
            <p style="color:red">A conta foi criada, mas não foi possível enviar o email de confirmação. Usa a opção para reenviar na página de entrada.</p>
        <?php else: ?>
            <p>Se o email for válido, enviámos-te uma mensagem com o link de confirmação.</p>
        <?php endif; ?>
    <?php else: ?>
        <?php foreach ($erros as $erro): ?>
            <p style="color:red"><?= e($erro) ?></p>
        <?php endforeach; ?>
        <form method="post">
            <?= csrf_campo() ?>
            <p><label>Nome <input type="text" name="nome" value="<?= e($_POST['nome'] ?? '') ?>" required></label></p>
            <p><label>Email <input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required></label></p>
            <p><label>Password <input type="password" name="password" required></label></p>
            <button type="submit">Registar</button>
        </form>
        <p>Já tens conta? <a href="login.php">Entrar</a></p>
    <?php endif; ?>
</body>
</html>