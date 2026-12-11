-- =====================================================
-- market_id OBRIGATÓRIO (Etapa 2 da plataforma)
-- =====================================================
--
-- Na migração anterior, market_id nasceu com o valor
-- padrão 1 para o sistema antigo continuar funcionando.
-- Agora todas as telas informam o mercado ao gravar,
-- então o padrão sai: um registro sem mercado passa a
-- dar erro, em vez de cair calado no mercado 1.
--
-- Também refaz os vínculos do Acamps a partir das contas:
-- quem foi criado ou teve o papel trocado na tela Usuários
-- DEPOIS da migração anterior ainda não tinha vínculo, e
-- sem vínculo a conta não entra mais.
--
-- Não altera compras, produtos, pessoas nem estoque.
--
-- Rodar UMA vez, junto com a versão que filtra por mercado:
--   ./deploy.sh database/migrations/2026-12-11-market-id-required.sql
--

DELETE FROM memberships
WHERE (role = 'gathering_admin' AND gathering_id = 1)
   OR (role = 'seller' AND market_id = 1);


INSERT INTO memberships
    (account_id, role, gathering_id)
SELECT
    id, 'gathering_admin', 1
FROM accounts
WHERE role = 'admin';


INSERT INTO memberships
    (account_id, role, market_id)
SELECT
    id, 'seller', 1
FROM accounts
WHERE role = 'seller';


ALTER TABLE categories ALTER COLUMN market_id DROP DEFAULT;

ALTER TABLE teams ALTER COLUMN market_id DROP DEFAULT;

ALTER TABLE products ALTER COLUMN market_id DROP DEFAULT;

ALTER TABLE people ALTER COLUMN market_id DROP DEFAULT;

ALTER TABLE purchases ALTER COLUMN market_id DROP DEFAULT;

ALTER TABLE purchase_items ALTER COLUMN market_id DROP DEFAULT;

ALTER TABLE purchase_payments ALTER COLUMN market_id DROP DEFAULT;

ALTER TABLE stock_movements ALTER COLUMN market_id DROP DEFAULT;

ALTER TABLE payment_fees ALTER COLUMN market_id DROP DEFAULT;
