-- Execute once on an existing Carmelito's database.
-- Lets a product be deleted from the lists and from the stock while its past
-- sales stay in the reports. NULL = product not deleted.

ALTER TABLE products
    ADD COLUMN deleted_at DATETIME NULL AFTER active;
