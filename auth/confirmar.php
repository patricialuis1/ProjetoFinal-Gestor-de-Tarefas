<?php
require __DIR__ . '/../src/init.php';

$token = $_GET['token'] ?? '';
$uid = $token !== '' ? consumir_token($token, 'confirmar_email') : null;

if ($uid) {
    $st = db()->prepare("UPDATE utilizadores SET email_confirmado = 1 WHERE id = :id");
    $st->execute([':id' => $uid]);
}

render_header('Confirmar email');
?>

<div class="card" style="max-width: 460px; margin: 2rem auto;">
    <?php if ($uid): ?>
        <h1>Email confirmado!</h1>
        <div class="alert alert-ok">A tua conta foi ativada com sucesso.</div>
        <a href="login.php" class="btn">Entrar</a>
    <?php else: ?>
        <h1>Link inválido ou expirado</h1>
        <div class="alert alert-err">Não foi possível confirmar o email com este link.</div>
        <a href="registo.php" class="btn btn-secondary">Voltar ao registo</a>
    <?php endif; ?>
</div>

<?php render_footer(); ?>