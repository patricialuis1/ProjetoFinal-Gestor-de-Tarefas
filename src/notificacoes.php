<?php

function criar_notificacao(int $uid, string $mensagem, ?string $link = null): void {
    $st = db()->prepare("INSERT INTO notificacoes (utilizador_id, mensagem, link)
        VALUES (:u, :m, :l)");
    $st->execute([
        ':u' => $uid,
        ':m' => mb_substr($mensagem, 0, 255),
        ':l' => $link,
    ]);
}

function contar_notificacoes_nao_lidas(int $uid): int {
    $st = db()->prepare("SELECT COUNT(*) FROM notificacoes
        WHERE utilizador_id = :u AND lida = 0");
    $st->execute([':u' => $uid]);
    return (int)$st->fetchColumn();
}

function listar_notificacoes(int $uid, int $limite = 50): array {
    $st = db()->prepare("SELECT * FROM notificacoes
        WHERE utilizador_id = :u
        ORDER BY lida ASC, criado_em DESC
        LIMIT " . (int)$limite);
    $st->execute([':u' => $uid]);
    return $st->fetchAll();
}

function marcar_notificacao_lida(int $nid, int $uid): ?string {
    $pdo = db();
    $st = $pdo->prepare("SELECT link FROM notificacoes WHERE id = :id AND utilizador_id = :u");
    $st->execute([':id' => $nid, ':u' => $uid]);
    $link = $st->fetchColumn();
    if ($link === false) {
        return null;
    }

    $st = $pdo->prepare("UPDATE notificacoes SET lida = 1 WHERE id = :id AND utilizador_id = :u");
    $st->execute([':id' => $nid, ':u' => $uid]);

    return is_string($link) ? $link : '';
}

function marcar_todas_lidas(int $uid): void {
    $st = db()->prepare("UPDATE notificacoes SET lida = 1 WHERE utilizador_id = :u AND lida = 0");
    $st->execute([':u' => $uid]);
}