<?php

declare(strict_types=1);

use App\Database\Migration;

class M20261206000001AddStatusToHostResources extends Migration
{
    public function up(\PDO $pdo): void
    {
        foreach (['ca_event_category', 'ca_venue'] as $table) {
            $hostColumns = $pdo->query("SHOW COLUMNS FROM {$table} LIKE 'HOST_ID'")->fetchAll();
            if (!$hostColumns) {
                $pdo->exec("ALTER TABLE {$table} ADD COLUMN HOST_ID INT NULL AFTER ID");
            }
            $columns = $pdo->query("SHOW COLUMNS FROM {$table} LIKE 'STATUS'")->fetchAll();
            if (!$columns) {
                $pdo->exec("ALTER TABLE {$table} ADD COLUMN STATUS INT NOT NULL DEFAULT 1 AFTER HOST_ID");
            }
            $pdo->exec("UPDATE {$table} SET STATUS = 1 WHERE STATUS IS NULL");
        }
    }

    public function down(\PDO $pdo): void
    {
        foreach (['ca_event_category', 'ca_venue'] as $table) {
            $columns = $pdo->query("SHOW COLUMNS FROM {$table} LIKE 'STATUS'")->fetchAll();
            if ($columns) $pdo->exec("ALTER TABLE {$table} DROP COLUMN STATUS");
        }
    }
}
