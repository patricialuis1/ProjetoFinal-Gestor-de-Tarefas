<?php
require __DIR__ . '/src/init.php';

$u = utilizador_atual();
if (!$u) {
    header('Location: /auth/login.php');
    exit;
}

$uid = (int)$u['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'marcar_todas') {
        marcar_todas_lidas($uid);
        header('Location: /notificacoes.php');
        exit;
    }

    if ($acao === 'abrir' || $acao === 'marcar_lida') {
        $nid  = (int)($_POST['notificacao_id'] ?? 0);
        $link = marcar_notificacao_lida($nid, $uid);

        if ($acao === 'abrir' && $link && str_starts_with($link, '/') && !str_starts_with($link, '//')) {
            header('Location: ' . $link);
            exit;
        }
        header('Location: /notificacoes.php');
        exit;
    }
}

$notificacoes = listar_notificacoes($uid);
$naoLidas = contar_notificacoes_nao_lidas($uid);

render_header('Notificações');
?>

<div class="page-head">
    <h1>Notificações</h1>
    <?php if ($naoLidas > 0): ?>
        <form method="post">
            <?= csrf_campo() ?>
            <input type="hidden" name="acao" value="marcar_todas">
            <button type="submit" class="btn btn-secondary">Marcar todas como lidas</button>
        </form>
    <?php endif; ?>
</div>

<div class="card">
    <?php if (!$notificacoes): ?>
        <p class="muted">Ainda não tens notificações.</p>
    <?php else: ?>
        <ul class="notif-list">
            <?php foreach ($notificacoes as $n): ?>
                <li class="notif-item <?= $n['lida'] ? 'is-read' : 'is-unread' ?>">
                    <div>
                        <p class="notif-msg"><?= e($n['mensagem']) ?></p>
                        <small class="muted"><?= e(date('d/m/Y H:i', strtotime($n['criado_em']))) ?></small>
                    </div>
                    <div class="actions">
                        <?php if (!empty($n['link'])): ?>
                            <form method="post">
                                <?= csrf_campo() ?>
                                <input type="hidden" name="acao" value="abrir">
                                <input type="hidden" name="notificacao_id" value="<?= (int)$n['id'] ?>">
                                <button type="submit" class="btn btn-sm">Abrir</button>
                            </form>
                        <?php endif; ?>
                        <?php if (!$n['lida']): ?>
                            <form method="post">
                                <?= csrf_campo() ?>
                                <input type="hidden" name="acao" value="marcar_lida">
                                <input type="hidden" name="notificacao_id" value="<?= (int)$n['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-secondary">Marcar lida</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>

<?php render_footer(); ?>