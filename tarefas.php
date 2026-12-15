<?php
require __DIR__ . '/src/init.php';

$u = utilizador_atual();
if (!$u) {
    header('Location: /auth/login.php');
    exit;
}

$uid = (int)$u['id'];
$tid = (int)($_GET['id'] ?? $_POST['tarefa_id'] ?? 0);

$st = db()->prepare("SELECT t.*, g.nome AS grupo_nome,
        r.nome AS responsavel_nome, c.nome AS criada_por_nome
    FROM tarefas t
    JOIN grupos g ON g.id = t.grupo_id
    LEFT JOIN utilizadores r ON r.id = t.responsavel_id
    JOIN utilizadores c ON c.id = t.criada_por
    WHERE t.id = :id");
$st->execute([':id' => $tid]);
$tarefa = $st->fetch();

if (!$tarefa) {
    http_response_code(404);
    exit('Tarefa não encontrada.');
}

$gid = (int)$tarefa['grupo_id'];
exigir_membro($gid, $uid);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'comentar') {
        $corpo = trim($_POST['corpo'] ?? '');
        if ($corpo === '' || mb_strlen($corpo) > 2000) {
            $_SESSION['flash'] = ['tipo' => 'erro', 'msg' => 'Escreve um comentário válido (máx. 2000 caracteres).'];
        } else {
            adicionar_comentario($tid, $gid, $uid, $u['nome'], $corpo);
            $_SESSION['flash'] = ['tipo' => 'ok', 'msg' => 'Comentário publicado.'];
        }
        header('Location: /tarefa.php?id=' . $tid);
        exit;
    }

    if ($acao === 'alterar_estado') {
        $estado = $_POST['estado'] ?? '';
        if (alterar_estado_tarefa($tid, $gid, $estado)) {
            $_SESSION['flash'] = ['tipo' => 'ok', 'msg' => 'Estado atualizado.'];
        }
        header('Location: /tarefa.php?id=' . $tid);
        exit;
    }
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$comentarios = comentarios_da_tarefa($tid);
$hoje = date('Y-m-d');
$atrasada = $tarefa['estado'] !== 'concluida' && $tarefa['prazo'] && $tarefa['prazo'] < $hoje;
$estadosLabels = [
    'pendente'  => 'Pendente',
    'em_curso'  => 'Em curso',
    'concluida' => 'Concluída',
];

render_header($tarefa['titulo']);
?>

<p class="breadcrumb">
    <a href="/grupo.php?id=<?= $gid ?>">← Voltar a <?= e($tarefa['grupo_nome']) ?></a>
</p>

<?php if ($flash): ?>
    <div class="alert alert-<?= $flash['tipo'] === 'ok' ? 'ok' : 'err' ?>">
        <?= e($flash['msg']) ?>
    </div>
<?php endif; ?>

<div class="card">
    <div class="page-head">
        <div>
            <h1><?= e($tarefa['titulo']) ?></h1>
            <div class="meta">
                <span class="badge badge-<?= e($tarefa['estado']) ?>">
                    <?= e($estadosLabels[$tarefa['estado']] ?? $tarefa['estado']) ?>
                </span>
                <?php if ($atrasada): ?>
                    <span class="badge badge-danger">Em atraso</span>
                <?php endif; ?>
                <span>Responsável: <b><?= e($tarefa['responsavel_nome'] ?? 'Sem responsável') ?></b></span>
                <span>Prazo: <b><?= $tarefa['prazo'] ? e(date('d/m/Y', strtotime($tarefa['prazo']))) : 'Sem prazo' ?></b></span>
                <span>Criada por: <?= e($tarefa['criada_por_nome']) ?></span>
            </div>
        </div>
        <div class="actions">
            <a class="btn btn-secondary" href="/grupo.php?id=<?= $gid ?>&editar=<?= $tid ?>">Editar</a>
        </div>
    </div>

    <?php if (!empty($tarefa['descricao'])): ?>
        <p class="task-desc"><?= nl2br(e($tarefa['descricao'])) ?></p>
    <?php endif; ?>

    <div class="actions" style="margin-top: 1rem;">
        <?php foreach ($estadosLabels as $val => $label): ?>
            <?php if ($tarefa['estado'] !== $val): ?>
                <form method="post">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="acao" value="alterar_estado">
                    <input type="hidden" name="estado" value="<?= e($val) ?>">
                    <button type="submit" class="btn btn-sm btn-secondary">Marcar como <?= e($label) ?></button>
                </form>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
</div>

<div class="card">
    <h2>Comentários (<?= count($comentarios) ?>)</h2>

    <?php if (!$comentarios): ?>
        <p class="muted">Ainda não há comentários nesta tarefa.</p>
    <?php else: ?>
        <div class="comments-list">
            <?php foreach ($comentarios as $c): ?>
                <div class="comment">
                    <div class="comment-head">
                        <b><?= e($c['autor_nome']) ?></b>
                        <small class="muted"><?= e(date('d/m/Y H:i', strtotime($c['criado_em']))) ?></small>
                    </div>
                    <p><?= nl2br(e($c['corpo'])) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="post" class="comment-form">
        <?= csrf_campo() ?>
        <input type="hidden" name="acao" value="comentar">
        <label for="corpo">Novo comentário</label>
        <textarea id="corpo" name="corpo" rows="3" maxlength="2000" placeholder="Escreve uma atualização ou dúvida..." required></textarea>
        <button type="submit" class="btn">Publicar comentário</button>
    </form>
</div>

<?php render_footer(); ?>