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

render_header('Nova password');
?>

<div class="card" style="max-width: 460px; margin: 2rem auto;">
    <h1>Nova password</h1>
    <?php if ($feito): ?>
        <div class="alert alert-ok">Password alterada com sucesso.</div>
        <a href="login.php" class="btn">Entrar</a>
    <?php elseif (!$valido && !$erro): ?>
        <div class="alert alert-err">Link inválido ou expirado.</div>
        <a href="recuperar.php" class="btn btn-secondary">Pedir novo link</a>
    <?php else: ?>
        <?php if ($erro): ?>
            <div class="alert alert-err"><?= e($erro) ?></div>
        <?php endif; ?>
        <?php if ($valido): ?>
            <form method="post">
                <?= csrf_campo() ?>
                <input type="hidden" name="token" value="<?= e($token) ?>">
                <p><label>Nova password (mín. 8 caracteres)
                    <input type="password" name="password" minlength="8" required>
                </label></p>
                <button type="submit" class="btn">Guardar</button>
            </form>
        <?php else: ?>
            <a href="recuperar.php" class="btn btn-secondary">Pedir novo link</a>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php render_footer(); ?>