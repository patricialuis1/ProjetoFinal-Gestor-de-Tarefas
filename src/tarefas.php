<?php

function tarefas_do_grupo(int $gid): array {
    $st = db()->prepare("SELECT t.*,
            r.nome AS responsavel_nome,
            c.nome AS criada_por_nome
        FROM tarefas t
        LEFT JOIN utilizadores r ON r.id = t.responsavel_id
        JOIN utilizadores c ON c.id = t.criada_por
        WHERE t.grupo_id = :g
        ORDER BY (t.estado = 'concluida') ASC,
                 (t.prazo IS NULL) ASC,
                 t.prazo ASC,
                 t.id DESC");
    $st->execute([':g' => $gid]);
    return $st->fetchAll();
}

function obter_tarefa(int $tid, int $gid): ?array {
    $st = db()->prepare("SELECT * FROM tarefas WHERE id = :id AND grupo_id = :g");
    $st->execute([':id' => $tid, ':g' => $gid]);
    return $st->fetch() ?: null;
}

function notificar_atribuicao_tarefa(int $tid, int $gid, string $titulo, ?string $prazo, int $responsavelId): void {
    $st = db()->prepare("SELECT nome FROM grupos WHERE id = :g");
    $st->execute([':g' => $gid]);
    $grupoNome = (string)$st->fetchColumn();

    criar_notificacao(
        $responsavelId,
        'Foi-te atribuída a tarefa "' . $titulo . '" no grupo ' . $grupoNome . '.',
        '/tarefa.php?id=' . $tid
    );

    $st = db()->prepare("SELECT nome, email, pref_notificacao
        FROM utilizadores
        WHERE id = :id AND email_confirmado = 1");
    $st->execute([':id' => $responsavelId]);
    $dest = $st->fetch();

    if (!$dest || $dest['pref_notificacao'] !== 'imediata') {
        return;
    }

    $link = rtrim($GLOBALS['config']['site_url'], '/') . '/tarefa.php?id=' . $tid;
    $prazoTexto = $prazo ? date('d/m/Y', strtotime($prazo)) : 'Sem prazo';

    $html = '<p>Olá ' . e($dest['nome']) . ',</p>'
          . '<p>Foi-te atribuída uma tarefa no grupo <b>' . e($grupoNome) . '</b>:</p>'
          . '<ul>'
          . '<li><b>Tarefa:</b> ' . e($titulo) . '</li>'
          . '<li><b>Prazo:</b> ' . e($prazoTexto) . '</li>'
          . '</ul>'
          . '<p><a href="' . e($link) . '">Ver tarefa</a></p>';

    enviarMail($dest['email'], 'Nova tarefa atribuída: ' . $titulo, $html);
}

function criar_tarefa(
    int $gid,
    string $titulo,
    ?string $descricao,
    ?string $prazo,
    ?int $responsavelId,
    int $criadaPor
): int {
    if ($responsavelId !== null && !e_membro_do_grupo($gid, $responsavelId)) {
        $responsavelId = null;
    }

    $pdo = db();
    $st = $pdo->prepare("INSERT INTO tarefas (grupo_id, titulo, descricao, prazo, responsavel_id, criada_por)
        VALUES (:g, :t, :d, :p, :r, :c)");
    $st->execute([
        ':g' => $gid,
        ':t' => $titulo,
        ':d' => $descricao !== '' ? $descricao : null,
        ':p' => $prazo !== '' ? $prazo : null,
        ':r' => $responsavelId,
        ':c' => $criadaPor,
    ]);
    $tid = (int)$pdo->lastInsertId();

    if ($responsavelId !== null) {
        notificar_atribuicao_tarefa($tid, $gid, $titulo, $prazo ?: null, $responsavelId);
    }

    return $tid;
}

function atualizar_tarefa(
    int $tid,
    int $gid,
    string $titulo,
    ?string $descricao,
    ?string $prazo,
    ?int $responsavelId,
    string $estado
): bool {
    $atual = obter_tarefa($tid, $gid);
    if (!$atual) {
        return false;
    }

    $estadosValidos = ['pendente', 'em_curso', 'concluida'];
    if (!in_array($estado, $estadosValidos, true)) {
        $estado = $atual['estado'];
    }

    if ($responsavelId !== null && !e_membro_do_grupo($gid, $responsavelId)) {
        $responsavelId = null;
    }

    $st = db()->prepare("UPDATE tarefas
        SET titulo = :t, descricao = :d, prazo = :p, responsavel_id = :r, estado = :e
        WHERE id = :id AND grupo_id = :g");
    $ok = $st->execute([
        ':t'  => $titulo,
        ':d'  => $descricao !== '' ? $descricao : null,
        ':p'  => $prazo !== '' ? $prazo : null,
        ':r'  => $responsavelId,
        ':e'  => $estado,
        ':id' => $tid,
        ':g'  => $gid,
    ]);

    $respAnterior = $atual['responsavel_id'] !== null ? (int)$atual['responsavel_id'] : null;
    if ($ok && $responsavelId !== null && $responsavelId !== $respAnterior) {
        notificar_atribuicao_tarefa($tid, $gid, $titulo, $prazo ?: null, $responsavelId);
    }

    return $ok;
}

function alterar_estado_tarefa(int $tid, int $gid, string $estado): bool {
    if (!in_array($estado, ['pendente', 'em_curso', 'concluida'], true)) {
        return false;
    }
    $st = db()->prepare("UPDATE tarefas SET estado = :e WHERE id = :id AND grupo_id = :g");
    return $st->execute([':e' => $estado, ':id' => $tid, ':g' => $gid]);
}

function eliminar_tarefa(int $tid, int $gid): bool {
    $st = db()->prepare("DELETE FROM tarefas WHERE id = :id AND grupo_id = :g");
    return $st->execute([':id' => $tid, ':g' => $gid]);
}