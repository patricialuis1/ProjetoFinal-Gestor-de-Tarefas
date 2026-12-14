<?php
require __DIR__ . '/src/init.php';
$u = exigir_login();
$gid = (int)($_GET['id'] ?? 0);
$g = exigir_membro($gid, (int)$u['id']);
$souDono = ((int)$g['dono_id'] === (int)$u['id']);
$msg = '';
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    if (!$souDono) {
        http_response_code(403);
        exit('Só o dono do grupo gere os membros.');
    }
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'convidar') {
        $email = strtolower(trim($_POST['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erro = 'Email inválido.';
        } else {
            $token = criar_convite($gid, $email, (int)$u['id']);
            $link = $GLOBALS['config']['site_url'] . '/convite.php?token=' . $token;
            enviarMail($email, 'Convite para o grupo ' . $g['nome'],
                '<p>' . e($u['nome']) . ' convidou-te para o grupo <b>' . e($g['nome']) . '</b>.</p>'
              . '<p>Aceita aqui: <a href="' . $link . '">' . $link . '</a></p>'
              . '<p>O convite é válido durante 7 dias e só pode ser usado uma vez.</p>');
            $msg = 'Convite enviado para ' . $email . '.';
        }
    }

    if ($acao === 'remover') {
        $mid = (int)($_POST['utilizador_id'] ?? 0);
        if ($mid === (int)$g['dono_id']) {
            $erro = 'O dono não pode ser removido.';
        } else {
            $st = db()->prepare("DELETE FROM membros_grupo WHERE grupo_id = :g AND utilizador_id = :u");
            $st->execute([':g' => $gid, ':u' => $mid]);
            $st = db()->prepare("UPDATE tarefas SET responsavel_id = NULL
                WHERE grupo_id = :g AND responsavel_id = :u");
            $st->execute([':g' => $gid, ':u' => $mid]);
            $msg = 'Membro removido.';
        }
    }
}
$membros = membros_do_grupo($gid);
?>
<!DOCTYPE html>
<html lang="pt">
<head><meta charset="UTF-8"><title><?= e($g['nome']) ?></title></head>
<body>
<p><a href="painel.php">← Painel</a></p>
<h1><?= e($g['nome']) ?></h1>
<?php if ($msg): ?><p style="color:green"><?= e($msg) ?></p><?php endif; ?>
<?php if ($erro): ?><p style="color:red"><?= e($erro) ?></p><?php endif; ?>

<h2>Membros</h2>
<ul>
<?php foreach ($membros as $m): ?>
    <li><?= e($m['nome']) ?> (<?= e($m['email']) ?>)
    <?php if ((int)$m['id'] === (int)$g['dono_id']): ?>
        — dono
    <?php elseif ($souDono): ?>
        <form method="post" style="display:inline">
            <?= csrf_campo() ?>
            <input type="hidden" name="acao" value="remover">
            <input type="hidden" name="utilizador_id" value="<?= (int)$m['id'] ?>">
            <button type="submit">Remover</button>
        </form>
    <?php endif; ?>
    </li>
<?php endforeach; ?>
</ul>

<?php if ($souDono): ?>
<h2>Convidar por email</h2>
<form method="post">
    <?= csrf_campo() ?>
    <input type="hidden" name="acao" value="convidar">
    <p><label>Email <input type="email" name="email" required></label></p>
    <button type="submit">Enviar convite</button>
</form>
<?php endif; ?>

<h2>Tarefas</h2>
<p>(a seguir)</p>
</body>
</html>