<?php
require __DIR__ . '/src/init.php';

$u = utilizador_atual();
if (!$u) {
    header('Location: /auth/login.php');
    exit;
}

$uid   = (int)$u['id'];
$gid   = (int)($_GET['id'] ?? $_POST['grupo_id'] ?? 0);
$grupo = exigir_membro($gid, $uid);
$eDono = ((int)$grupo['dono_id'] === $uid);

function redirecionar_grupo(int $gid, string $tipo, string $msg): never {
    $_SESSION['flash'] = ['tipo' => $tipo, 'msg' => $msg];
    header('Location: /grupo.php?id=' . $gid);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'convidar') {
        if (!$eDono) {
            http_response_code(403);
            exit('Apenas o dono pode convidar membros.');
        }
        $email = strtolower(trim($_POST['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            redirecionar_grupo($gid, 'erro', 'Email inválido.');
        }

        $token = criar_convite($gid, $email, $uid);
        $link  = rtrim($GLOBALS['config']['site_url'], '/') . '/convite.php?token=' . urlencode($token);

        $html = '<p>Olá,</p>'
              . '<p><b>' . e($u['nome']) . '</b> convidou-te para o grupo <b>' . e($grupo['nome']) . '</b>.</p>'
              . '<p>Aceita o convite aqui: <a href="' . e($link) . '">' . e($link) . '</a></p>'
              . '<p>O convite é de uso único e válido durante 7 dias. Se ainda não tens conta, podes registar-te a partir do link.</p>';

        $enviado = enviarMail($email, 'Convite para o grupo ' . $grupo['nome'], $html);
        if ($enviado) {
            redirecionar_grupo($gid, 'ok', 'Convite enviado para ' . $email . '.');
        }
        redirecionar_grupo($gid, 'erro', 'Convite criado, mas falhou o envio de email.');
    }

    if ($acao === 'remover_membro') {
        if (!$eDono) {
            http_response_code(403);
            exit('Apenas o dono pode remover membros.');
        }
        $alvoId = (int)($_POST['membro_id'] ?? 0);
        if (remover_membro($gid, $uid, $alvoId)) {
            redirecionar_grupo($gid, 'ok', 'Membro removido do grupo.');
        }
        redirecionar_grupo($gid, 'erro', 'Não foi possível remover o membro.');
    }

    if ($acao === 'criar_tarefa') {
        $titulo = trim($_POST['titulo'] ?? '');
        $desc   = trim($_POST['descricao'] ?? '');
        $prazo  = trim($_POST['prazo'] ?? '');
        $resp   = ($_POST['responsavel_id'] ?? '') !== '' ? (int)$_POST['responsavel_id'] : null;

        if ($titulo === '' || mb_strlen($titulo) > 150) {
            redirecionar_grupo($gid, 'erro', 'O título da tarefa é obrigatório (máx. 150 caracteres).');
        }
        if ($prazo !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $prazo)) {
            redirecionar_grupo($gid, 'erro', 'Data de prazo inválida.');
        }

        criar_tarefa($gid, $titulo, $desc, $prazo, $resp, $uid);
        redirecionar_grupo($gid, 'ok', 'Tarefa criada com sucesso.');
    }

    if ($acao === 'editar_tarefa') {
        $tid    = (int)($_POST['tarefa_id'] ?? 0);
        $titulo = trim($_POST['titulo'] ?? '');
        $desc   = trim($_POST['descricao'] ?? '');
        $prazo  = trim($_POST['prazo'] ?? '');
        $resp   = ($_POST['responsavel_id'] ?? '') !== '' ? (int)$_POST['responsavel_id'] : null;
        $estado = $_POST['estado'] ?? 'pendente';

        if ($titulo === '' || mb_strlen($titulo) > 150) {
            redirecionar_grupo($gid, 'erro', 'O título da tarefa é obrigatório (máx. 150 caracteres).');
        }
        if ($prazo !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $prazo)) {
            redirecionar_grupo($gid, 'erro', 'Data de prazo inválida.');
        }

        if (atualizar_tarefa($tid, $gid, $titulo, $desc, $prazo, $resp, $estado)) {
            redirecionar_grupo($gid, 'ok', 'Tarefa atualizada.');
        }
        redirecionar_grupo($gid, 'erro', 'Tarefa não encontrada.');
    }

    if ($acao === 'alterar_estado') {
        $tid    = (int)($_POST['tarefa_id'] ?? 0);
        $estado = $_POST['estado'] ?? '';
        if (alterar_estado_tarefa($tid, $gid, $estado)) {
            redirecionar_grupo($gid, 'ok', 'Estado atualizado.');
        }
        redirecionar_grupo($gid, 'erro', 'Não foi possível alterar o estado.');
    }

    if ($acao === 'eliminar_tarefa') {
        $tid = (int)($_POST['tarefa_id'] ?? 0);
        eliminar_tarefa($tid, $gid);
        redirecionar_grupo($gid, 'ok', 'Tarefa eliminada.');
    }
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$membros = membros_do_grupo($gid);
$tarefas = tarefas_do_grupo($gid);

$filtro = $_GET['filtro'] ?? 'todas';
$tarefasFiltradas = array_filter($tarefas, function ($t) use ($filtro, $uid) {
    return match ($filtro) {
        'pendente', 'em_curso', 'concluida' => $t['estado'] === $filtro,
        'minhas' => (int)$t['responsavel_id'] === $uid,
        default => true,
    };
});

$editarId     = isset($_GET['editar']) ? (int)$_GET['editar'] : 0;
$tarefaEditar = $editarId > 0 ? obter_tarefa($editarId, $gid) : null;

$convitesPendentes = [];
if ($eDono) {
    $st = db()->prepare("SELECT email, expira_em FROM convites
        WHERE grupo_id = :g AND usado = 0 AND expira_em > NOW()
        ORDER BY criado_em DESC");
    $st->execute([':g' => $gid]);
    $convitesPendentes = $st->fetchAll();
}

$hoje = date('Y-m-d');
$estadosLabels = [
    'pendente'  => 'Pendente',
    'em_curso'  => 'Em curso',
    'concluida' => 'Concluída',
];

render_header($grupo['nome']);
?>

<p class="breadcrumb"><a href="/painel.php">← Voltar ao painel</a></p>

<div class="page-head">
    <h1><?= e($grupo['nome']) ?></h1>
</div>

<?php if ($flash): ?>
    <div class="alert alert-<?= $flash['tipo'] === 'ok' ? 'ok' : 'err' ?>">
        <?= e($flash['msg']) ?>
    </div>
<?php endif; ?>

<div class="card">
    <?php if ($tarefaEditar): ?>
        <h2>Editar tarefa</h2>
        <form method="post">
            <?= csrf_campo() ?>
            <input type="hidden" name="acao" value="editar_tarefa">
            <input type="hidden" name="tarefa_id" value="<?= (int)$tarefaEditar['id'] ?>">

            <p><label>Título
                <input type="text" name="titulo" maxlength="150" value="<?= e($tarefaEditar['titulo']) ?>" required>
            </label></p>

            <p><label>Descrição
                <textarea name="descricao" rows="3"><?= e($tarefaEditar['descricao'] ?? '') ?></textarea>
            </label></p>

            <p><label>Prazo
                <input type="date" name="prazo" value="<?= e($tarefaEditar['prazo'] ?? '') ?>">
            </label></p>

            <p><label>Responsável
                <select name="responsavel_id">
                    <option value="">— Sem responsável —</option>
                    <?php foreach ($membros as $m): ?>
                        <option value="<?= (int)$m['id'] ?>" <?= ((int)$tarefaEditar['responsavel_id'] === (int)$m['id']) ? 'selected' : '' ?>>
                            <?= e($m['nome']) ?> (<?= e($m['email']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </label></p>

            <p><label>Estado
                <select name="estado">
                    <?php foreach ($estadosLabels as $val => $label): ?>
                        <option value="<?= e($val) ?>" <?= $tarefaEditar['estado'] === $val ? 'selected' : '' ?>>
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label></p>

            <div class="actions">
                <button type="submit" class="btn">Guardar alterações</button>
                <a href="/grupo.php?id=<?= $gid ?>" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    <?php else: ?>
        <h2>Nova tarefa</h2>
        <form method="post">
            <?= csrf_campo() ?>
            <input type="hidden" name="acao" value="criar_tarefa">

            <p><label>Título
                <input type="text" name="titulo" maxlength="150" required>
            </label></p>

            <p><label>Descrição
                <textarea name="descricao" rows="3"></textarea>
            </label></p>

            <p><label>Prazo
                <input type="date" name="prazo">
            </label></p>

            <p><label>Responsável
                <select name="responsavel_id">
                    <option value="">— Sem responsável —</option>
                    <?php foreach ($membros as $m): ?>
                        <option value="<?= (int)$m['id'] ?>">
                            <?= e($m['nome']) ?> (<?= e($m['email']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </label></p>

            <button type="submit" class="btn">Criar tarefa</button>
        </form>
    <?php endif; ?>
</div>

<div class="card">
    <div class="page-head">
        <h2>Tarefas</h2>
        <div class="actions">
            <?php
            $filtros = [
                'todas'     => 'Todas',
                'minhas'    => 'Minhas',
                'pendente'  => 'Pendentes',
                'em_curso'  => 'Em curso',
                'concluida' => 'Concluídas',
            ];
            foreach ($filtros as $k => $lbl):
            ?>
                <a href="/grupo.php?id=<?= $gid ?>&filtro=<?= $k ?>"
                   class="btn btn-sm <?= $filtro === $k ? '' : 'btn-secondary' ?>">
                    <?= e($lbl) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if (!$tarefasFiltradas): ?>
        <p class="muted">Sem tarefas para mostrar.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Tarefa</th>
                    <th>Responsável</th>
                    <th>Prazo</th>
                    <th>Estado</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tarefasFiltradas as $t): ?>
                    <?php $atrasada = $t['estado'] !== 'concluida' && $t['prazo'] && $t['prazo'] < $hoje; ?>
                    <tr>
                        <td>
                            <a href="/tarefa.php?id=<?= (int)$t['id'] ?>"><b><?= e($t['titulo']) ?></b></a>
                            <?php if (!empty($t['descricao'])): ?>
                                <br><small class="muted"><?= nl2br(e($t['descricao'])) ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?= e($t['responsavel_nome'] ?? '—') ?></td>
                        <td>
                            <?= $t['prazo'] ? e(date('d/m/Y', strtotime($t['prazo']))) : '<span class="muted">—</span>' ?>
                            <?php if ($atrasada): ?>
                                <br><span class="badge badge-danger">Em atraso</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge badge-<?= e($t['estado']) ?>">
                                <?= e($estadosLabels[$t['estado']] ?? $t['estado']) ?>
                            </span>
                        </td>
                        <td>
                            <div class="actions">
                                <a class="btn btn-sm btn-secondary" href="/tarefa.php?id=<?= (int)$t['id'] ?>">Abrir</a>
                                <?php if ($t['estado'] !== 'concluida'): ?>
                                    <form method="post" class="inline-form">
                                        <?= csrf_campo() ?>
                                        <input type="hidden" name="acao" value="alterar_estado">
                                        <input type="hidden" name="tarefa_id" value="<?= (int)$t['id'] ?>">
                                        <input type="hidden" name="estado" value="concluida">
                                        <button type="submit" class="btn btn-sm">Concluir</button>
                                    </form>
                                <?php else: ?>
                                    <form method="post" class="inline-form">
                                        <?= csrf_campo() ?>
                                        <input type="hidden" name="acao" value="alterar_estado">
                                        <input type="hidden" name="tarefa_id" value="<?= (int)$t['id'] ?>">
                                        <input type="hidden" name="estado" value="pendente">
                                        <button type="submit" class="btn btn-sm btn-secondary">Reabrir</button>
                                    </form>
                                <?php endif; ?>
                                <a class="btn btn-sm btn-secondary" href="/grupo.php?id=<?= $gid ?>&editar=<?= (int)$t['id'] ?>">Editar</a>
                                <form method="post" class="inline-form" onsubmit="return confirm('Eliminar esta tarefa?');">
                                    <?= csrf_campo() ?>
                                    <input type="hidden" name="acao" value="eliminar_tarefa">
                                    <input type="hidden" name="tarefa_id" value="<?= (int)$t['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<div class="card">
    <h2>Membros (<?= count($membros) ?>)</h2>
    <ul>
        <?php foreach ($membros as $m): ?>
            <li style="margin-bottom: 0.5rem;">
                <?= e($m['nome']) ?> <span class="muted">(<?= e($m['email']) ?>)</span>
                <?php if ((int)$m['id'] === (int)$grupo['dono_id']): ?>
                    <span class="badge badge-em_curso">Dono</span>
                <?php elseif ($eDono): ?>
                    <form method="post" class="inline-form" onsubmit="return confirm('Remover este membro do grupo?');">
                        <?= csrf_campo() ?>
                        <input type="hidden" name="acao" value="remover_membro">
                        <input type="hidden" name="membro_id" value="<?= (int)$m['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-danger">Remover</button>
                    </form>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>

    <?php if ($eDono): ?>
        <h3>Convidar membro</h3>
        <form method="post" class="actions">
            <?= csrf_campo() ?>
            <input type="hidden" name="acao" value="convidar">
            <input type="email" name="email" placeholder="email@exemplo.pt" required style="max-width: 320px;">
            <button type="submit" class="btn">Enviar convite</button>
        </form>

        <?php if ($convitesPendentes): ?>
            <h3>Convites pendentes</h3>
            <ul>
                <?php foreach ($convitesPendentes as $c): ?>
                    <li>
                        <?= e($c['email']) ?>
                        <span class="muted">(expira em <?= e(date('d/m/Y H:i', strtotime($c['expira_em']))) ?>)</span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php render_footer(); ?>