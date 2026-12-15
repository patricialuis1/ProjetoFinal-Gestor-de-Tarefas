<?php
require __DIR__ . '/src/init.php';

$u = utilizador_atual();
if (!$u) {
    header('Location: /auth/login.php');
    exit;
}

$uid = (int)$u['id'];
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $nome = trim($_POST['nome'] ?? '');
    if ($nome === '' || mb_strlen($nome) > 100) {
        $erro = 'Indica um nome válido para o grupo (máx. 100 caracteres).';
    } else {
        $gid = criar_grupo($nome, $uid);
        header('Location: /grupo.php?id=' . $gid);
        exit;
    }
}

$grupos = grupos_do_utilizador($uid);

$st = db()->prepare("SELECT t.id, t.grupo_id, t.titulo, t.prazo, t.estado, g.nome AS grupo_nome
    FROM tarefas t
    JOIN grupos g ON g.id = t.grupo_id
    WHERE t.responsavel_id = :u AND t.estado <> 'concluida'
    ORDER BY (t.prazo IS NULL) ASC, t.prazo ASC, t.id DESC");
$st->execute([':u' => $uid]);
$minhasTarefas = $st->fetchAll();

$hoje = date('Y-m-d');
$estadosLabels = [
    'pendente'  => 'Pendente',
    'em_curso'  => 'Em curso',
    'concluida' => 'Concluída',
];

render_header('Painel');
?>

<div class="page-head">
    <div>
        <h1>Painel</h1>
        <p class="muted">Olá, <b><?= e($u['nome']) ?></b></p>
    </div>
</div>

<div class="card">
    <h2>Os meus grupos</h2>
    <?php if (!$grupos): ?>
        <p class="muted">Ainda não pertences a nenhum grupo.</p>
    <?php else: ?>
        <ul>
            <?php foreach ($grupos as $g): ?>
                <li style="margin-bottom: 0.45rem;">
                    <a href="/grupo.php?id=<?= (int)$g['id'] ?>"><b><?= e($g['nome']) ?></b></a>
                    <?php if ((int)$g['dono_id'] === $uid): ?>
                        <span class="badge badge-em_curso">Dono</span>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <h3>Criar novo grupo</h3>
    <?php if ($erro): ?>
        <div class="alert alert-err"><?= e($erro) ?></div>
    <?php endif; ?>
    <form method="post" class="actions">
        <?= csrf_campo() ?>
        <input type="text" name="nome" maxlength="100" placeholder="Nome do novo grupo" required style="max-width: 320px;">
        <button type="submit" class="btn">Criar grupo</button>
    </form>
</div>

<div class="card">
    <h2>As minhas tarefas por concluir</h2>
    <?php if (!$minhasTarefas): ?>
        <p class="muted">Não tens tarefas pendentes atribuídas.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Tarefa</th>
                    <th>Grupo</th>
                    <th>Estado</th>
                    <th>Prazo</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($minhasTarefas as $t): ?>
                    <?php $atrasada = $t['prazo'] && $t['prazo'] < $hoje; ?>
                    <tr>
                        <td><a href="/tarefa.php?id=<?= (int)$t['id'] ?>"><b><?= e($t['titulo']) ?></b></a></td>
                        <td><a href="/grupo.php?id=<?= (int)$t['grupo_id'] ?>"><?= e($t['grupo_nome']) ?></a></td>
                        <td>
                            <span class="badge badge-<?= e($t['estado']) ?>">
                                <?= e($estadosLabels[$t['estado']] ?? $t['estado']) ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($t['prazo']): ?>
                                <?= e(date('d/m/Y', strtotime($t['prazo']))) ?>
                                <?php if ($atrasada): ?>
                                    <span class="badge badge-danger">Em atraso</span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="muted">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php render_footer(); ?>