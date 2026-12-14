<?php
require __DIR__ . '/src/init.php';

$token = $_GET['token'] ?? $_POST['token'] ?? '';
$info = $token !== '' ? convite_info($token) : null;
$u = utilizador_atual();

// Aceitar (só em POST, com CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $u) {
    csrf_verificar();
    $gid = aceitar_convite($token, (int)$u['id']);
    if ($gid) {
        unset($_SESSION['convite_token']);
        header('Location: grupo.php?id=' . $gid);
        exit;
    }
    $info = null; // convite já usado ou expirado
}

// Sem sessão: guarda o token para continuar depois do login/registo
if (!$u && $info) {
    $_SESSION['convite_token'] = $token;
}
?>
<!DOCTYPE html>
<html lang="pt">
<head><meta charset="UTF-8"><title>Convite</title></head>
<body>
<h1>Convite para grupo</h1>
<?php if (!$info): ?>
    <p>Convite inválido, expirado ou já usado.</p>
    <p><a href="painel.php">Ir para o painel</a></p>
<?php elseif ($u): ?>
    <p>Foste convidado para o grupo <b><?= e($info['grupo_nome']) ?></b>.</p>
    <form method="post">
        <?= csrf_campo() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <button type="submit">Aceitar convite</button>
    </form>
<?php else: ?>
    <p>Foste convidado para o grupo <b><?= e($info['grupo_nome']) ?></b>.</p>
    <p>Para aceitar, entra na tua conta ou cria uma (depois de confirmares o email, volta a abrir o link do convite).</p>
    <p><a href="auth/login.php">Entrar</a> | <a href="auth/registo.php">Criar conta</a></p>
<?php endif; ?>
</body>
</html>