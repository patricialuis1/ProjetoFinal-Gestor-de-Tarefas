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
            $link = rtrim($GLOBALS['config']['site_url'], '/') . '/auth/nova_password.php?token=' . $token;
            enviarMail($email, 'Recuperar password',
                '<p>Olá ' . e($u['nome']) . ',</p>'
              . '<p>Para definires uma nova password: <a href="' . $link . '">' . $link . '</a></p>'
              . '<p>O link é válido durante 30 minutos e só pode ser usado uma vez.</p>');
        }
        $enviado = true;
    }
}

render_header('Recuperar password');
?>

<div class="card" style="max-width: 460px; margin: 2rem auto;">
    <h1>Recuperar password</h1>
    <?php if ($enviado): ?>
        <div class="alert alert-ok">Se o email existir, enviámos um link para definires uma nova password.</div>
    <?php else: ?>
        <?php if ($erro): ?>
            <div class="alert alert-err"><?= e($erro) ?></div>
        <?php endif; ?>
        <form method="post">
            <?= csrf_campo() ?>
            <p><label>Email
                <input type="email" name="email" required>
            </label></p>
            <button type="submit" class="btn">Enviar link</button>
        </form>
    <?php endif; ?>
    <p class="muted" style="margin-top: 1rem;"><a href="login.php">Voltar ao login</a></p>
</div>

<?php render_footer(); ?>