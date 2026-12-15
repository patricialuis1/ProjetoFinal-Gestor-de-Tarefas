<?php
function criar_grupo(string $nome, int $uid): int {
    $pdo = db();
    $pdo->beginTransaction();
    $st = $pdo->prepare("INSERT INTO grupos (nome, dono_id) VALUES (:n, :u)");
    $st->execute([':n' => $nome, ':u' => $uid]);
    $gid = (int)$pdo->lastInsertId();
    $st = $pdo->prepare("INSERT INTO membros_grupo (grupo_id, utilizador_id) VALUES (:g, :u)");
    $st->execute([':g' => $gid, ':u' => $uid]);
    $pdo->commit();
    return $gid;
}

function grupos_do_utilizador(int $uid): array {
    $st = db()->prepare("SELECT g.id, g.nome, g.dono_id
        FROM grupos g JOIN membros_grupo m ON m.grupo_id = g.id
        WHERE m.utilizador_id = :u ORDER BY g.nome");
    $st->execute([':u' => $uid]);
    return $st->fetchAll();
}

function exigir_membro(int $gid, int $uid): array {
    $st = db()->prepare("SELECT g.* FROM grupos g
        JOIN membros_grupo m ON m.grupo_id = g.id
        WHERE g.id = :g AND m.utilizador_id = :u");
    $st->execute([':g' => $gid, ':u' => $uid]);
    $g = $st->fetch();
    if (!$g) {
        http_response_code(403);
        exit('Não tens acesso a este grupo.');
    }
    return $g;
}

function membros_do_grupo(int $gid): array {
    $st = db()->prepare("SELECT u.id, u.nome, u.email
        FROM utilizadores u JOIN membros_grupo m ON m.utilizador_id = u.id
        WHERE m.grupo_id = :g ORDER BY u.nome");
    $st->execute([':g' => $gid]);
    return $st->fetchAll();
}

function criar_convite(int $gid, string $email, int $criadoPor): string {
    $token = bin2hex(random_bytes(32));
    $st = db()->prepare("INSERT INTO convites (grupo_id, email, token_hash, expira_em, criado_por)
        VALUES (:g, :e, :h, DATE_ADD(NOW(), INTERVAL 7 DAY), :c)");
    $st->execute([':g' => $gid, ':e' => $email,
                  ':h' => hash('sha256', $token), ':c' => $criadoPor]);
    return $token;
}

function convite_info(string $token): ?array {
    $st = db()->prepare("SELECT c.grupo_id, c.email, g.nome AS grupo_nome
        FROM convites c JOIN grupos g ON g.id = c.grupo_id
        WHERE c.token_hash = :h AND c.usado = 0 AND c.expira_em > NOW()");
    $st->execute([':h' => hash('sha256', $token)]);
    return $st->fetch() ?: null;
}

function aceitar_convite(string $token, int $uid): ?int {
    $h = hash('sha256', $token);
    $pdo = db();
    $pdo->beginTransaction();
    $st = $pdo->prepare("UPDATE convites SET usado = 1
        WHERE token_hash = :h AND usado = 0 AND expira_em > NOW()");
    $st->execute([':h' => $h]);
    if ($st->rowCount() !== 1) {
        $pdo->rollBack();
        return null;
    }
    $st = $pdo->prepare("SELECT grupo_id FROM convites WHERE token_hash = :h");
    $st->execute([':h' => $h]);
    $gid = (int)$st->fetchColumn();

    $st = $pdo->prepare("INSERT IGNORE INTO membros_grupo (grupo_id, utilizador_id) VALUES (:g, :u)");
    $st->execute([':g' => $gid, ':u' => $uid]);
    $pdo->commit();
    return $gid;
}

function e_membro_do_grupo(int $gid, int $uid): bool {
    $st = db()->prepare("SELECT 1 FROM membros_grupo WHERE grupo_id = :g AND utilizador_id = :u");
    $st->execute([':g' => $gid, ':u' => $uid]);
    return (bool)$st->fetchColumn();
}

function remover_membro(int $gid, int $donoId, int $alvoUid): bool {
    if ($donoId === $alvoUid) {
        return false;
    }

    $pdo = db();
    $st = $pdo->prepare("SELECT dono_id FROM grupos WHERE id = :g");
    $st->execute([':g' => $gid]);
    if ((int)$st->fetchColumn() !== $donoId) {
        return false;
    }

    $pdo->beginTransaction();
    $st = $pdo->prepare("UPDATE tarefas SET responsavel_id = NULL
        WHERE grupo_id = :g AND responsavel_id = :u");
    $st->execute([':g' => $gid, ':u' => $alvoUid]);

    $st = $pdo->prepare("DELETE FROM membros_grupo
        WHERE grupo_id = :g AND utilizador_id = :u");
    $st->execute([':g' => $gid, ':u' => $alvoUid]);
    $removido = $st->rowCount() === 1;
    $pdo->commit();

    return $removido;
}