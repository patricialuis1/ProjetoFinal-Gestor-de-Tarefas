<?php
require __DIR__ . '/../src/init.php';

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pass  = $_POST['password'] ?? '';

    if (demasiadas_tentativas($email)) {
        $erro = 'Demasiadas tentativas. Tenta novamente dentro de 15 minutos.';
    } else {
        $st = db()->prepare("SELECT id, password_hash, email_confirmado FROM utilizadores WHERE email = :e");
        $st->execute([':e' => $email]);
        $u = $st->fetch();

        if ($u && password_verify($pass, $u['password_hash'])) {
            if (!$u['email_confirmado']) {
                $erro = 'Confirma primeiro o teu email.';
            } else {
                session_regenerate_id(true);
                $_SESSION['uid'] = (int)$u['id'];
                if (!empty($_SESSION['convite_token'])) {
                    header('Location: /convite.php?token=' . urlencode($_SESSION['convite_token']));
                } else {
                    header('Location: /painel.php');
                }
                exit;
            }
        } else {
            registar_tentativa($email);
            $erro = 'Email ou password incorretos.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head><meta charset="UTF-8"><title>Entrar</title></head>
<body>
    <h1>Entrar</h1>
    <?php if ($erro): ?><p style="color:red"><?= e($erro) ?></p><?php endif; ?>
    <form method="post">
        <?= csrf_campo() ?>
        <p><label>Email <input type="email" name="email" required></label></p>
        <p><label>Password <input type="password" name="password" required></label></p>
        <button type="submit">Entrar</button>
    </form>
    <p><a href="registo.php">Criar conta</a></p>
    <p><a href="reenviar_confirmacao.php">Reenviar email de confirmação</a></p>
    <p><a href="recuperar.php">Esqueci-me da password</a></p>
</body>
</html>