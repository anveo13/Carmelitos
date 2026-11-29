-- Execute once on an existing Carmelito's database.
-- Adds an optional observation to each purchase. Old purchases stay without one.

ALTER TABLE purchases
    ADD COLUMN notes VARCHAR(255) NULL AFTER is_courtesy;
