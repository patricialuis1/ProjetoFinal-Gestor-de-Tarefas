<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function enviarMail(string $para, string $assunto, string $corpoHtml): bool {
    $c = $GLOBALS['config']['smtp'];

    // Modo de teste: guarda o email na BD em vez de o enviar
    if (($c['modo'] ?? 'smtp') === 'log') {
        $st = db()->prepare("INSERT INTO emails_log (para, assunto, corpo)
            VALUES (:p, :a, :c)");
        return $st->execute([':p' => $para, ':a' => $assunto, ':c' => $corpoHtml]);
    }

    // Modo real: SMTP com PHPMailer
    require_once __DIR__ . '/PHPMailer/Exception.php';
    require_once __DIR__ . '/PHPMailer/PHPMailer.php';
    require_once __DIR__ . '/PHPMailer/SMTP.php';

    $m = new PHPMailer(true);
    try {
        $m->isSMTP();
        $m->Host       = $c['host'];
        $m->SMTPAuth   = true;
        $m->Username   = $c['user'];
        $m->Password   = $c['pass'];
        $m->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $m->Port       = $c['porta'];
        $m->CharSet    = 'UTF-8';
        $m->setFrom($c['user'], 'Gestor de Tarefas');
        $m->addAddress($para);
        $m->isHTML(true);
        $m->Subject = $assunto;
        $m->Body    = $corpoHtml;
        $m->AltBody = strip_tags($corpoHtml);
        $m->send();
        return true;
    } catch (Exception $e) {
        error_log('Erro ao enviar email: ' . $m->ErrorInfo);
        return false;
    }
}