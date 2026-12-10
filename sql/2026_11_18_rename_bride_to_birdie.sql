-- Rename the legacy birdie table and normalize its columns.
-- Run once against the application database before deploying the code changes.
RENAME TABLE `ca_bride` TO `ca_birdie`;
ALTER TABLE `ca_birdie`
    CHANGE COLUMN `BRIDIE` `BIRDIE_NAME` VARCHAR(255) NOT NULL,
    CHANGE COLUMN `BRIDE` `BIRDIE_COST` DECIMAL(10,2) NOT NULL DEFAULT 0.00;
