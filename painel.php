<?php
require __DIR__ . '/src/init.php';
$u = exigir_login();
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $nome = trim($_POST['nome'] ?? '');
    if ($nome === '' || mb_strlen($nome) > 100) {
        $erro = 'Indica um nome para o grupo (até 100 caracteres).';
    } else {
        $gid = criar_grupo($nome, (int)$u['id']);
        header('Location: grupo.php?id=' . $gid);
        exit;
    }
}
$grupos = grupos_do_utilizador((int)$u['id']);
?>
<!DOCTYPE html>
<html lang="pt">
<head><meta charset="UTF-8"><title>Painel</title></head>
<body>
<h1>Olá, <?= e($u['nome']) ?>!</h1>

<h2>Os meus grupos</h2>
<?php if (!$grupos): ?>
    <p>Ainda não tens grupos.</p>
<?php else: ?>
    <ul>
    <?php foreach ($grupos as $g): ?>
        <li><a href="grupo.php?id=<?= (int)$g['id'] ?>"><?= e($g['nome']) ?></a>
            <?= $g['dono_id'] == $u['id'] ? '(dono)' : '' ?></li>
    <?php endforeach; ?>
    </ul>
<?php endif; ?>

<h2>Criar grupo</h2>
<?php if ($erro): ?><p style="color:red"><?= e($erro) ?></p><?php endif; ?>
<form method="post">
    <?= csrf_campo() ?>
    <p><label>Nome <input type="text" name="nome" maxlength="100" required></label></p>
    <button type="submit">Criar</button>
</form>

<form method="post" action="/auth/logout.php">
    <?= csrf_campo() ?>
    <button type="submit">Sair</button>
</form>
</body>
</html>