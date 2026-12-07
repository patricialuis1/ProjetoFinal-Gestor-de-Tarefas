SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS tentativas_login;
DROP TABLE IF EXISTS tokens;
DROP TABLE IF EXISTS utilizadores;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE utilizadores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    email_confirmado TINYINT(1) NOT NULL DEFAULT 0,
    pref_notificacao ENUM('imediata','resumo','nenhuma') NOT NULL DEFAULT 'imediata',
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilizador_id INT NOT NULL,
    tipo ENUM('confirmar_email','recuperar_pass') NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expira_em DATETIME NOT NULL,
    usado TINYINT(1) NOT NULL DEFAULT 0,
    INDEX (token_hash),
    FOREIGN KEY (utilizador_id) REFERENCES utilizadores(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE tentativas_login (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NOT NULL,
    ip VARCHAR(45) NOT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (email, criado_em),
    INDEX (ip, criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;git add .
git commit -m "Adiciona tabelas de autenticação"
git push