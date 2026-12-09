-- =====================================================
-- CONTAS E PAPÉIS (Etapa 1 da plataforma)
-- =====================================================
--
-- accounts = quem entra no sistema: nome, WhatsApp,
--            senha e papel (admin ou vendedor).
--
-- As contas de hoje (tabela admins) são copiadas como
-- administradoras. A tabela admins não é alterada nem
-- apagada: fica como reserva.
--
-- created_by = quem lançou a compra, recebeu o pagamento
--            ou mexeu no estoque. Registros antigos
--            ficam vazios ("não informado").
--
-- Rodar UMA vez, antes de publicar esta versão:
--   ./deploy.sh database/migrations/2026-12-09-accounts.sql
--

CREATE TABLE accounts (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    whatsapp VARCHAR(20) NULL,
    username VARCHAR(100) NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'seller') NOT NULL DEFAULT 'seller',
    is_owner TINYINT(1) NOT NULL DEFAULT 0,
    active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_accounts_whatsapp (whatsapp),
    UNIQUE KEY uq_accounts_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


INSERT INTO accounts
    (id, name, username, password_hash, role, is_owner, active, created_at)
SELECT
    id, username, username, password_hash, 'admin', 1, active, created_at
FROM admins;


ALTER TABLE purchases
    ADD COLUMN created_by INT UNSIGNED NULL,
    ADD KEY idx_purchases_created_by (created_by),
    ADD CONSTRAINT fk_purchases_created_by
        FOREIGN KEY (created_by) REFERENCES accounts (id)
        ON DELETE SET NULL
        ON UPDATE CASCADE;


ALTER TABLE purchase_payments
    ADD COLUMN created_by INT UNSIGNED NULL,
    ADD KEY idx_purchase_payments_created_by (created_by),
    ADD CONSTRAINT fk_purchase_payments_created_by
        FOREIGN KEY (created_by) REFERENCES accounts (id)
        ON DELETE SET NULL
        ON UPDATE CASCADE;


ALTER TABLE stock_movements
    ADD COLUMN created_by INT UNSIGNED NULL,
    ADD KEY idx_stock_movements_created_by (created_by),
    ADD CONSTRAINT fk_stock_movements_created_by
        FOREIGN KEY (created_by) REFERENCES accounts (id)
        ON DELETE SET NULL
        ON UPDATE CASCADE;
