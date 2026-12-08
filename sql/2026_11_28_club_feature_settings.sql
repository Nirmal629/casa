-- Club feature flags. Existing clubs remain active; new features are off by default.
ALTER TABLE `ca_clubs`
    ADD COLUMN `STORE` BIT(1) NOT NULL DEFAULT b'0' AFTER `status`,
    ADD COLUMN `TOURNAMENT` BIT(1) NOT NULL DEFAULT b'0' AFTER `STORE`;
