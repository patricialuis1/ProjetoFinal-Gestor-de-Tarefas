<?php

function comentarios_da_tarefa(int $tid): array {
    $st = db()->prepare("SELECT c.id, c.corpo, c.criado_em, u.id AS autor_id, u.nome AS autor_nome
        FROM comentarios c
        JOIN utilizadores u ON u.id = c.utilizador_id
        WHERE c.tarefa_id = :t
        ORDER BY c.criado_em ASC, c.id ASC");
    $st->execute([':t' => $tid]);
    return $st->fetchAll();
}

function adicionar_comentario(int $tid, int $gid, int $autorId, string $autorNome, string $corpo): int {
    $pdo = db();
    $st = $pdo->prepare("INSERT INTO comentarios (tarefa_id, utilizador_id, corpo)
        VALUES (:t, :u, :c)");
    $st->execute([':t' => $tid, ':u' => $autorId, ':c' => $corpo]);
    $cid = (int)$pdo->lastInsertId();

    $st = $pdo->prepare("SELECT t.titulo, t.criada_por, t.responsavel_id, g.nome AS grupo_nome
        FROM tarefas t
        JOIN grupos g ON g.id = t.grupo_id
        WHERE t.id = :t AND t.grupo_id = :g");
    $st->execute([':t' => $tid, ':g' => $gid]);
    $tarefa = $st->fetch();
    if (!$tarefa) {
        return $cid;
    }

    $st = $pdo->prepare("SELECT DISTINCT u.id, u.nome, u.email, u.email_confirmado, u.pref_notificacao
        FROM utilizadores u
        JOIN membros_grupo mg ON mg.utilizador_id = u.id AND mg.grupo_id = :g
        WHERE u.id <> :autor
          AND (
              u.id = :criador
              OR u.id = :resp
              OR u.id IN (SELECT utilizador_id FROM comentarios WHERE tarefa_id = :t)
          )");
    $st->execute([
        ':g'       => $gid,
        ':autor'   => $autorId,
        ':criador' => (int)$tarefa['criada_por'],
        ':resp'    => (int)($tarefa['responsavel_id'] ?? 0),
        ':t'       => $tid,
    ]);
    $participantes = $st->fetchAll();

    $linkRel  = '/tarefa.php?id=' . $tid;
    $linkAbs  = rtrim($GLOBALS['config']['site_url'], '/') . $linkRel;
    $resumo   = mb_strlen($corpo) > 120 ? mb_substr($corpo, 0, 120) . '…' : $corpo;

    foreach ($participantes as $p) {
        criar_notificacao(
            (int)$p['id'],
            $autorNome . ' comentou na tarefa "' . $tarefa['titulo'] . '".',
            $linkRel
        );

        if ((int)$p['email_confirmado'] === 1 && $p['pref_notificacao'] === 'imediata') {
            $html = '<p>Olá ' . e($p['nome']) . ',</p>'
                  . '<p><b>' . e($autorNome) . '</b> comentou na tarefa <b>' . e($tarefa['titulo'])
                  . '</b> (grupo ' . e($tarefa['grupo_nome']) . '):</p>'
                  . '<blockquote>' . nl2br(e($resumo)) . '</blockquote>'
                  . '<p><a href="' . e($linkAbs) . '">Ver conversa</a></p>';
            enviarMail($p['email'], 'Novo comentário em: ' . $tarefa['titulo'], $html);
        }
    }

    return $cid;
}