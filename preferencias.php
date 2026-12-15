<?php
require __DIR__ . '/src/init.php';

$u = utilizador_atual();
if (!$u) {
    header('Location: /auth/login.php');
    exit;
}

$uid = (int)$u['id'];
$guardado = false;
$erro = '';
$opcoesValidas = ['imediata', 'resumo', 'nenhuma'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $pref = $_POST['pref_notificacao'] ?? '';

    if (in_array($pref, $opcoesValidas, true)) {
        $st = db()->prepare("UPDATE utilizadores SET pref_notificacao = :p WHERE id = :id");
        $st->execute([':p' => $pref, ':id' => $uid]);
        $guardado = true;
    } else {
        $erro = 'Opção inválida.';
    }
}

$st = db()->prepare("SELECT pref_notificacao FROM utilizadores WHERE id = :id");
$st->execute([':id' => $uid]);
$prefAtual = (string)$st->fetchColumn();

render_header('Preferências');
?>

<p class="breadcrumb"><a href="/painel.php">← Voltar ao painel</a></p>

<div class="card">
    <h1>Preferências de notificação</h1>

    <?php if ($guardado): ?>
        <div class="alert alert-ok">Preferências guardadas com sucesso.</div>
    <?php endif; ?>
    <?php if ($erro): ?>
        <div class="alert alert-err"><?= e($erro) ?></div>
    <?php endif; ?>

    <form method="post">
        <?= csrf_campo() ?>
        <p>
            <label style="color: var(--text); cursor: pointer;">
                <input type="radio" name="pref_notificacao" value="imediata" <?= $prefAtual === 'imediata' ? 'checked' : '' ?>>
                <b>Imediatas + resumo diário</b> — email ao atribuírem-te tarefas/comentários e resumo diário às 8h.
            </label>
        </p>
        <p>
            <label style="color: var(--text); cursor: pointer;">
                <input type="radio" name="pref_notificacao" value="resumo" <?= $prefAtual === 'resumo' ? 'checked' : '' ?>>
                <b>Só resumo diário</b> — apenas o resumo das 8h com tarefas de hoje e em atraso.
            </label>
        </p>
        <p>
            <label style="color: var(--text); cursor: pointer;">
                <input type="radio" name="pref_notificacao" value="nenhuma" <?= $prefAtual === 'nenhuma' ? 'checked' : '' ?>>
                <b>Nenhuma</b> — sem emails de tarefas (as notificações no site continuam disponíveis).
            </label>
        </p>
        <button type="submit" class="btn">Guardar preferências</button>
    </form>
</div>

<?php render_footer(); ?>