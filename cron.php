<?php
date_default_timezone_set('Europe/Lisbon');
require __DIR__ . '/src/init.php';

if (PHP_SAPI !== 'cli') {
    $chaveEsperada = (string)($GLOBALS['config']['cron_key'] ?? '');
    $chaveRecebida = (string)($_GET['chave'] ?? '');
    if ($chaveEsperada === '' || !hash_equals($chaveEsperada, $chaveRecebida)) {
        http_response_code(403);
        exit('Acesso negado.');
    }
    header('Content-Type: text/plain; charset=UTF-8');
}

$hoje = date('Y-m-d');
$pdo  = db();

$stUsers = $pdo->prepare("SELECT u.id, u.nome, u.email
    FROM utilizadores u
    LEFT JOIN resumos_enviados r
           ON r.utilizador_id = u.id AND r.data = :hoje
    WHERE u.email_confirmado = 1
      AND u.pref_notificacao IN ('imediata', 'resumo')
      AND r.utilizador_id IS NULL");
$stUsers->execute([':hoje' => $hoje]);
$utilizadores = $stUsers->fetchAll();

$stTarefas = $pdo->prepare("SELECT t.id, t.grupo_id, t.titulo, t.prazo, t.estado, g.nome AS grupo_nome
    FROM tarefas t
    JOIN grupos g ON g.id = t.grupo_id
    WHERE t.responsavel_id = :uid
      AND t.estado <> 'concluida'
      AND t.prazo IS NOT NULL
      AND t.prazo <= :hoje
    ORDER BY t.prazo ASC, t.id ASC");

$stRegistar = $pdo->prepare("INSERT IGNORE INTO resumos_enviados (utilizador_id, data)
    VALUES (:uid, :hoje)");

$enviados = 0;
$baseUrl = rtrim($GLOBALS['config']['site_url'], '/');

foreach ($utilizadores as $user) {
    $stTarefas->execute([':uid' => $user['id'], ':hoje' => $hoje]);
    $tarefas = $stTarefas->fetchAll();

    if (!$tarefas) {
        continue;
    }

    $emAtraso = [];
    $paraHoje = [];
    foreach ($tarefas as $t) {
        if ($t['prazo'] < $hoje) {
            $emAtraso[] = $t;
        } else {
            $paraHoje[] = $t;
        }
    }

    $html = '<p>Olá ' . e($user['nome']) . ',</p>';
    $html .= '<p>Aqui está o teu resumo diário de tarefas (' . date('d/m/Y') . '):</p>';

    if ($emAtraso) {
        $html .= '<h3 style="color:#b91c1c;">Em atraso (' . count($emAtraso) . ')</h3><ul>';
        foreach ($emAtraso as $t) {
            $link = $baseUrl . '/tarefa.php?id=' . (int)$t['id'];
            $html .= '<li><b>' . e($t['titulo']) . '</b> — '
                   . e($t['grupo_nome'])
                   . ' (prazo: ' . date('d/m/Y', strtotime($t['prazo'])) . ') '
                   . '<a href="' . e($link) . '">Abrir</a></li>';
        }
        $html .= '</ul>';
    }

    if ($paraHoje) {
        $html .= '<h3>Vencem hoje (' . count($paraHoje) . ')</h3><ul>';
        foreach ($paraHoje as $t) {
            $link = $baseUrl . '/tarefa.php?id=' . (int)$t['id'];
            $html .= '<li><b>' . e($t['titulo']) . '</b> — '
                   . e($t['grupo_nome']) . ' '
                   . '<a href="' . e($link) . '">Abrir</a></li>';
        }
        $html .= '</ul>';
    }

    $html .= '<p><small>Podes alterar a frequência destes avisos em <a href="'
           . e($baseUrl . '/preferencias.php') . '">Preferências</a>.</small></p>';

    if (enviarMail($user['email'], 'Resumo diário de tarefas (' . date('d/m/Y') . ')', $html)) {
        $stRegistar->execute([':uid' => $user['id'], ':hoje' => $hoje]);
        $enviados++;
    }
}

echo "Resumo concluído ({$hoje}): {$enviados} email(s) enviado(s).\n";