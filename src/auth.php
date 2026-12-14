<?php
function ip_cliente(): string {
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

// Limite: 5 tentativas por email e 20 por IP, nos últimos 15 minutos
// Limite: 5 por email e 20 por IP, nos últimos 15 minutos, por tipo
function demasiadas_tentativas(string $email, string $tipo = 'login'): bool {
    $st = db()->prepare("SELECT COUNT(*) FROM tentativas_login
        WHERE email = :e AND tipo = :t AND criado_em > (NOW() - INTERVAL 15 MINUTE)");
    $st->execute([':e' => $email, ':t' => $tipo]);
    if ($st->fetchColumn() >= 5) return true;

    $st = db()->prepare("SELECT COUNT(*) FROM tentativas_login
        WHERE ip = :i AND tipo = :t AND criado_em > (NOW() - INTERVAL 15 MINUTE)");
    $st->execute([':i' => ip_cliente(), ':t' => $tipo]);
    return $st->fetchColumn() >= 20;
}

function registar_tentativa(string $email, string $tipo = 'login'): void {
    $st = db()->prepare("INSERT INTO tentativas_login (email, ip, tipo) VALUES (:e, :i, :t)");
    $st->execute([':e' => $email, ':i' => ip_cliente(), ':t' => $tipo]);
}

// Só verifica se o token é válido, sem o gastar (para mostrar o formulário)
function token_valido(string $token, string $tipo): bool {
    $st = db()->prepare("SELECT COUNT(*) FROM tokens
        WHERE token_hash = :h AND tipo = :t AND usado = 0 AND expira_em > NOW()");
    $st->execute([':h' => hash('sha256', $token), ':t' => $tipo]);
    return $st->fetchColumn() > 0;
}

// Guarda o HASH do token na BD e devolve o token original (para o link)
function criar_token(int $utilizadorId, string $tipo, int $minutos): string {
    $token = bin2hex(random_bytes(32));
    $minutos = (int)$minutos;
    $st = db()->prepare("INSERT INTO tokens (utilizador_id, tipo, token_hash, expira_em)
        VALUES (:u, :t, :h, DATE_ADD(NOW(), INTERVAL $minutos MINUTE))");
    $st->execute([':u' => $utilizadorId, ':t' => $tipo, ':h' => hash('sha256', $token)]);
    return $token;
}

// Uso único: o UPDATE só afeta 1 linha se o token não foi usado e não expirou
function consumir_token(string $token, string $tipo): ?int {
    $h = hash('sha256', $token);
    $st = db()->prepare("UPDATE tokens SET usado = 1
        WHERE token_hash = :h AND tipo = :t AND usado = 0 AND expira_em > NOW()");
    $st->execute([':h' => $h, ':t' => $tipo]);
    if ($st->rowCount() !== 1) return null;

    $st = db()->prepare("SELECT utilizador_id FROM tokens WHERE token_hash = :h AND tipo = :t");
    $st->execute([':h' => $h, ':t' => $tipo]);
    return (int)$st->fetchColumn();
}

function utilizador_atual(): ?array {
    if (empty($_SESSION['uid'])) return null;
    $st = db()->prepare("SELECT id, nome, email, pref_notificacao FROM utilizadores WHERE id = :id");
    $st->execute([':id' => $_SESSION['uid']]);
    return $st->fetch() ?: null;
}

function exigir_login(): array {
    $u = utilizador_atual();
    if (!$u) {
        header('Location: /auth/login.php');
        exit;
    }
    return $u;
}