-- Add the missing selling price to the existing birdie catalog.
-- Existing rows retain their current cost; selling price defaults to the cost.
ALTER TABLE `ca_birdie`
    ADD COLUMN `BIRDIE_PRICE` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `BIRDIE_COST`;

UPDATE `ca_birdie`
SET `BIRDIE_PRICE` = `BIRDIE_COST`
WHERE `BIRDIE_PRICE` = 0.00;
