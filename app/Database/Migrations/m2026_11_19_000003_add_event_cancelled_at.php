<?php

declare(strict_types=1);

use App\Database\Migration;

class M20261119000003AddEventCancelledAt extends Migration
{
    public function up(\PDO $pdo): void
    {
        $columns = $pdo->query("SHOW COLUMNS FROM ca_events LIKE 'cancelledAt'")->fetchAll();
        if (!$columns) {
            $pdo->exec("ALTER TABLE ca_events ADD COLUMN cancelledAt DATETIME NULL AFTER STATUS");
        }
    }

    public function down(\PDO $pdo): void
    {
        $columns = $pdo->query("SHOW COLUMNS FROM ca_events LIKE 'cancelledAt'")->fetchAll();
        if ($columns) {
            $pdo->exec("ALTER TABLE ca_events DROP COLUMN cancelledAt");
        }
    }
}
