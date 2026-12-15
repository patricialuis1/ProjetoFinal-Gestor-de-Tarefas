<?php
require __DIR__ . '/../src/init.php';

$erros = [];
$enviado = false;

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
            $link = rtrim($GLOBALS['config']['site_url'], '/') . '/auth/confirmar.php?token=' . $token;
            enviarMail($email, 'Confirma o teu email',
                '<p>Olá ' . e($nome) . ',</p>'
              . '<p>Confirma o teu email aqui: <a href="' . $link . '">' . $link . '</a></p>'
              . '<p>O link é válido durante 24 horas.</p>');
        }
        $enviado = true;
    }
}

render_header('Criar conta');
?>

<div class="card" style="max-width: 460px; margin: 2rem auto;">
    <h1>Criar conta</h1>

    <?php if ($enviado): ?>
        <div class="alert alert-ok">Se o email for válido, enviámos-te uma mensagem com o link de confirmação.</div>
        <a href="login.php" class="btn btn-secondary">Ir para o login</a>
    <?php else: ?>
        <?php foreach ($erros as $erro): ?>
            <div class="alert alert-err"><?= e($erro) ?></div>
        <?php endforeach; ?>
        <form method="post">
            <?= csrf_campo() ?>
            <p><label>Nome
                <input type="text" name="nome" value="<?= e($_POST['nome'] ?? '') ?>" required>
            </label></p>
            <p><label>Email
                <input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required>
            </label></p>
            <p><label>Password (mín. 8 caracteres)
                <input type="password" name="password" minlength="8" required>
            </label></p>
            <button type="submit" class="btn">Registar</button>
        </form>
        <p class="muted" style="margin-top: 1rem;">Já tens conta? <a href="login.php">Entrar</a></p>
    <?php endif; ?>
</div>

<?php render_footer(); ?>