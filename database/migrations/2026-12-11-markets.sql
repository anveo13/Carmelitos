-- =====================================================
-- IGREJAS, ENCONTROS E MERCADOS (Etapa 2 da plataforma)
-- =====================================================
--
-- churches    = paróquias / igrejas
-- gatherings  = encontros. church_id vazio = encontro
--               independente, sem paróquia (ex.: Acamps)
-- markets     = o mercado de cada edição do encontro
-- memberships = vínculo de uma conta com uma igreja, um
--               encontro ou um mercado, com o papel
--
-- Tudo o que existe hoje vira o encontro independente
-- "Acamps", com um mercado ("2026", id 1).
--
-- As tabelas do dia a dia ganham market_id. Ele nasce
-- com o valor padrão 1: o sistema continua funcionando
-- igual enquanto as telas não filtram por mercado.
-- O padrão é retirado no fim da Etapa 2.
--
-- Não apaga nem altera nenhum dado existente.
--
-- Rodar UMA vez, antes de publicar esta versão:
--   ./deploy.sh database/migrations/2026-12-11-markets.sql
--

CREATE TABLE churches (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    city VARCHAR(100) NOT NULL,
    slug VARCHAR(120) NOT NULL,
    logo_path VARCHAR(255) NULL,
    primary_color VARCHAR(7) NULL,
    plan ENUM('none', 'parish') NOT NULL DEFAULT 'none',
    billing ENUM('annual', 'monthly') NULL,
    valid_until DATE NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_churches_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE gatherings (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    church_id INT UNSIGNED NULL,
    name VARCHAR(150) NOT NULL,
    slug VARCHAR(120) NOT NULL,
    logo_path VARCHAR(255) NULL,
    primary_color VARCHAR(7) NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_gatherings_church_slug (church_id, slug),
    KEY idx_gatherings_slug (slug),
    CONSTRAINT fk_gatherings_church
        FOREIGN KEY (church_id) REFERENCES churches (id)
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE markets (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    gathering_id INT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL,
    starts_on DATE NULL,
    ends_on DATE NULL,
    status ENUM('open', 'closed', 'archived') NOT NULL DEFAULT 'open',
    paid TINYINT(1) NOT NULL DEFAULT 0,
    closed_by INT UNSIGNED NULL,
    closed_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_markets_gathering (gathering_id),
    CONSTRAINT fk_markets_gathering
        FOREIGN KEY (gathering_id) REFERENCES gatherings (id)
        ON UPDATE CASCADE,
    CONSTRAINT fk_markets_closed_by
        FOREIGN KEY (closed_by) REFERENCES accounts (id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE memberships (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    account_id INT UNSIGNED NOT NULL,
    role ENUM('church_admin', 'gathering_admin', 'seller') NOT NULL,
    church_id INT UNSIGNED NULL,
    gathering_id INT UNSIGNED NULL,
    market_id INT UNSIGNED NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_memberships_account (account_id),
    KEY idx_memberships_church (church_id),
    KEY idx_memberships_gathering (gathering_id),
    KEY idx_memberships_market (market_id),
    CONSTRAINT fk_memberships_account
        FOREIGN KEY (account_id) REFERENCES accounts (id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_memberships_church
        FOREIGN KEY (church_id) REFERENCES churches (id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_memberships_gathering
        FOREIGN KEY (gathering_id) REFERENCES gatherings (id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_memberships_market
        FOREIGN KEY (market_id) REFERENCES markets (id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- -----------------------------------------------------
-- Os dados de hoje: encontro independente Acamps
-- -----------------------------------------------------

INSERT INTO gatherings
    (id, church_id, name, slug)
VALUES
    (1, NULL, 'Acamps', 'acamps');


INSERT INTO markets
    (id, gathering_id, name, status)
VALUES
    (1, 1, '2026', 'open');


-- Administradores de hoje: admins do encontro Acamps.
INSERT INTO memberships
    (account_id, role, gathering_id)
SELECT
    id, 'gathering_admin', 1
FROM accounts
WHERE role = 'admin';


-- Vendedores de hoje: vendedores do mercado 2026.
INSERT INTO memberships
    (account_id, role, market_id)
SELECT
    id, 'seller', 1
FROM accounts
WHERE role = 'seller';


-- -----------------------------------------------------
-- market_id nas tabelas do dia a dia
-- -----------------------------------------------------

ALTER TABLE categories
    ADD COLUMN market_id INT UNSIGNED NOT NULL DEFAULT 1 AFTER id,
    ADD KEY idx_categories_market (market_id),
    ADD CONSTRAINT fk_categories_market
        FOREIGN KEY (market_id) REFERENCES markets (id)
        ON UPDATE CASCADE,
    DROP INDEX uk_categories_name,
    ADD UNIQUE KEY uk_categories_market_name (market_id, name);


ALTER TABLE teams
    ADD COLUMN market_id INT UNSIGNED NOT NULL DEFAULT 1 AFTER id,
    ADD KEY idx_teams_market (market_id),
    ADD CONSTRAINT fk_teams_market
        FOREIGN KEY (market_id) REFERENCES markets (id)
        ON UPDATE CASCADE,
    DROP INDEX uk_teams_name,
    ADD UNIQUE KEY uk_teams_market_name (market_id, name);


ALTER TABLE products
    ADD COLUMN market_id INT UNSIGNED NOT NULL DEFAULT 1 AFTER id,
    ADD KEY idx_products_market (market_id),
    ADD CONSTRAINT fk_products_market
        FOREIGN KEY (market_id) REFERENCES markets (id)
        ON UPDATE CASCADE;


ALTER TABLE people
    ADD COLUMN market_id INT UNSIGNED NOT NULL DEFAULT 1 AFTER id,
    ADD KEY idx_people_market (market_id),
    ADD CONSTRAINT fk_people_market
        FOREIGN KEY (market_id) REFERENCES markets (id)
        ON UPDATE CASCADE;


ALTER TABLE purchases
    ADD COLUMN market_id INT UNSIGNED NOT NULL DEFAULT 1 AFTER id,
    ADD KEY idx_purchases_market (market_id),
    ADD CONSTRAINT fk_purchases_market
        FOREIGN KEY (market_id) REFERENCES markets (id)
        ON UPDATE CASCADE;


ALTER TABLE purchase_items
    ADD COLUMN market_id INT UNSIGNED NOT NULL DEFAULT 1 AFTER id,
    ADD KEY idx_purchase_items_market (market_id),
    ADD CONSTRAINT fk_purchase_items_market
        FOREIGN KEY (market_id) REFERENCES markets (id)
        ON UPDATE CASCADE;


ALTER TABLE purchase_payments
    ADD COLUMN market_id INT UNSIGNED NOT NULL DEFAULT 1 AFTER id,
    ADD KEY idx_purchase_payments_market (market_id),
    ADD CONSTRAINT fk_purchase_payments_market
        FOREIGN KEY (market_id) REFERENCES markets (id)
        ON UPDATE CASCADE;


ALTER TABLE stock_movements
    ADD COLUMN market_id INT UNSIGNED NOT NULL DEFAULT 1 AFTER id,
    ADD KEY idx_stock_movements_market (market_id),
    ADD CONSTRAINT fk_stock_movements_market
        FOREIGN KEY (market_id) REFERENCES markets (id)
        ON UPDATE CASCADE;


-- Juros: uma linha por forma de pagamento POR MERCADO.
ALTER TABLE payment_fees
    ADD COLUMN market_id INT UNSIGNED NOT NULL DEFAULT 1 FIRST,
    DROP PRIMARY KEY,
    ADD PRIMARY KEY (market_id, method),
    ADD CONSTRAINT fk_payment_fees_market
        FOREIGN KEY (market_id) REFERENCES markets (id)
        ON UPDATE CASCADE;
