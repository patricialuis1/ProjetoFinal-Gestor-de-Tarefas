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

render_header('Entrar');
?>

<div class="card" style="max-width: 460px; margin: 2rem auto;">
    <h1>Entrar</h1>
    <?php if ($erro): ?>
        <div class="alert alert-err"><?= e($erro) ?></div>
    <?php endif; ?>
    <form method="post">
        <?= csrf_campo() ?>
        <p><label>Email
            <input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required>
        </label></p>
        <p><label>Password
            <input type="password" name="password" required>
        </label></p>
        <button type="submit" class="btn">Entrar</button>
    </form>
    <p class="muted" style="margin-top: 1rem;">
        <a href="registo.php">Criar conta</a> · <a href="recuperar.php">Esqueci-me da password</a>
    </p>
</div>

<?php render_footer(); ?>