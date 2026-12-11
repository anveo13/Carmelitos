-- =====================================================
-- LOGOS (Etapa 8 da plataforma: personalização)
-- =====================================================
--
-- logos = a imagem da logo de cada paróquia e de cada
--         encontro, guardada no próprio banco.
--
-- Fica no banco (e não numa pasta) porque no servidor a
-- pasta do sistema é só de leitura, e assim a logo já
-- entra no backup diário junto com o resto.
--
-- A cor de cada um usa as colunas primary_color que já
-- existem em churches e gatherings.
--
-- Não altera nenhum dado existente.
--
-- Rodar UMA vez, antes de publicar esta versão:
--   ./deploy.sh database/migrations/2026-12-11-logos.sql
--

CREATE TABLE logos (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    owner_type ENUM('church', 'gathering') NOT NULL,
    owner_id INT UNSIGNED NOT NULL,
    mime VARCHAR(30) NOT NULL,
    data MEDIUMBLOB NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_logos_owner (owner_type, owner_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
