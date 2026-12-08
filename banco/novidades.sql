-- ASA Vende Ônibus - tabelas da tela "Enviar novidades"
-- Importe no banco asavende_onbus75 (phpMyAdmin > Importar). Não apaga nada.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS envios_novidades (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  assunto VARCHAR(200) NOT NULL,
  html MEDIUMTEXT NOT NULL,
  texto MEDIUMTEXT NOT NULL,
  total INT NOT NULL DEFAULT 0,
  enviados INT NOT NULL DEFAULT 0,
  falhas INT NOT NULL DEFAULT 0,
  status ENUM('enviando','concluido') NOT NULL DEFAULT 'enviando',
  criado_por VARCHAR(100) NOT NULL DEFAULT '',
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS envios_destinatarios (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  envio_id INT UNSIGNED NOT NULL,
  email VARCHAR(150) NOT NULL,
  nome VARCHAR(100) NOT NULL DEFAULT '',
  status ENUM('pendente','enviado','falha') NOT NULL DEFAULT 'pendente',
  enviado_em DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_envio (envio_id, status),
  KEY idx_enviado (status, enviado_em),
  CONSTRAINT fk_dest_envio FOREIGN KEY (envio_id) REFERENCES envios_novidades (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS descadastros (
  email VARCHAR(150) NOT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO configuracoes (chave, valor) VALUES ('novidades_limite_hora', '100');
