-- =====================================================
-- CONVITES E REDEFINIÇÃO DE SENHA (Etapa 6 da plataforma)
-- =====================================================
--
-- invites = links de uso único, com validade:
--
--   type 'invite'  convite para entrar num lugar com um
--                  papel (admin da paróquia, admin do
--                  encontro ou vendedor do mercado)
--   type 'reset'   link para a pessoa criar uma senha nova
--
-- O código do link não é guardado: só o "resumo" dele
-- (code_hash). Quem ler o banco não consegue montar o link.
--
-- Não altera nenhum dado existente.
--
-- Rodar UMA vez, antes de publicar esta versão:
--   ./deploy.sh database/migrations/2026-12-11-invites.sql
--

CREATE TABLE invites (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    code_hash CHAR(64) NOT NULL,
    type ENUM('invite', 'reset') NOT NULL,
    role ENUM('church_admin', 'gathering_admin', 'seller') NULL,
    church_id INT UNSIGNED NULL,
    gathering_id INT UNSIGNED NULL,
    market_id INT UNSIGNED NULL,
    account_id INT UNSIGNED NULL,
    created_by INT UNSIGNED NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    used_by INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_invites_code (code_hash),
    KEY idx_invites_gathering (gathering_id),
    KEY idx_invites_market (market_id),
    KEY idx_invites_church (church_id),
    CONSTRAINT fk_invites_church
        FOREIGN KEY (church_id) REFERENCES churches (id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_invites_gathering
        FOREIGN KEY (gathering_id) REFERENCES gatherings (id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_invites_market
        FOREIGN KEY (market_id) REFERENCES markets (id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_invites_account
        FOREIGN KEY (account_id) REFERENCES accounts (id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_invites_created_by
        FOREIGN KEY (created_by) REFERENCES accounts (id)
        ON DELETE SET NULL
        ON UPDATE CASCADE,
    CONSTRAINT fk_invites_used_by
        FOREIGN KEY (used_by) REFERENCES accounts (id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
