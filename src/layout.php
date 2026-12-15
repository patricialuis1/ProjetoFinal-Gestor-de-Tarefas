<?php

function render_header(string $titulo = 'Gestor de Tarefas'): void {
    $u = utilizador_atual();
    $naoLidas = $u ? contar_notificacoes_nao_lidas((int)$u['id']) : 0;
    ?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($titulo) ?> — Gestor de Tarefas</title>
    <link rel="stylesheet" href="/assets/style.css">
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <a class="brand" href="<?= $u ? '/painel.php' : '/index.php' ?>">
                <span class="brand-dot"></span> Gestor de Tarefas
            </a>
            <nav class="nav">
                <?php if ($u): ?>
                    <a href="/painel.php">Painel</a>
                    <a href="/notificacoes.php" class="nav-notif">
                        Notificações
                        <?php if ($naoLidas > 0): ?>
                            <span class="pill-count"><?= $naoLidas ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="/preferencias.php">Preferências</a>
                    <form method="post" action="/auth/logout.php" class="inline-form">
                        <?= csrf_campo() ?>
                        <button type="submit" class="btn btn-sm btn-secondary">Sair</button>
                    </form>
                <?php else: ?>
                    <a href="/auth/login.php">Entrar</a>
                    <a href="/auth/registo.php" class="btn btn-sm">Criar conta</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>
    <main class="container">
    <?php
}

function render_footer(): void {
    ?>
    </main>
</body>
</html>
    <?php
}