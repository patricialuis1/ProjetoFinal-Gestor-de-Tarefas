<?php
require __DIR__ . '/src/init.php';

$token = $_GET['token'] ?? $_POST['token'] ?? '';
$info = $token !== '' ? convite_info($token) : null;
$u = utilizador_atual();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $u) {
    csrf_verificar();
    $gid = aceitar_convite($token, (int)$u['id']);
    if ($gid) {
        unset($_SESSION['convite_token']);
        header('Location: /grupo.php?id=' . $gid);
        exit;
    }
    $info = null;
}

if (!$u && $info) {
    $_SESSION['convite_token'] = $token;
}

render_header('Convite');
?>

<div class="card">
    <h1>Convite para grupo</h1>
    <?php if (!$info): ?>
        <div class="alert alert-err">Convite inválido, expirado ou já usado.</div>
        <a href="/painel.php" class="btn btn-secondary">Ir para o painel</a>
    <?php elseif ($u): ?>
        <p>Foste convidado para o grupo <b><?= e($info['grupo_nome']) ?></b>.</p>
        <form method="post">
            <?= csrf_campo() ?>
            <input type="hidden" name="token" value="<?= e($token) ?>">
            <button type="submit" class="btn">Aceitar convite</button>
        </form>
    <?php else: ?>
        <p>Foste convidado para o grupo <b><?= e($info['grupo_nome']) ?></b>.</p>
        <p class="muted">Para aceitar, entra na tua conta ou cria uma (depois de confirmares o email, volta a abrir o link do convite).</p>
        <div class="actions">
            <a href="/auth/login.php" class="btn">Entrar</a>
            <a href="/auth/registo.php" class="btn btn-secondary">Criar conta</a>
        </div>
    <?php endif; ?>
</div>

<?php render_footer(); ?>