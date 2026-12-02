<?php
declare(strict_types=1);

use App\Db\Database;

/** Staging for restore: the backup arrives in small pieces and is checked before anything is replaced. */
return static function (Database $db): void {
    $options = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

    $db->exec("CREATE TABLE IF NOT EXISTS restore_jobs (
        id CHAR(32) NOT NULL PRIMARY KEY,
        status VARCHAR(10) NOT NULL DEFAULT 'upload',
        created_at DATETIME NOT NULL
    ) $options");

    $db->exec("CREATE TABLE IF NOT EXISTS restore_rows (
        job_id CHAR(32) NOT NULL,
        seq INT UNSIGNED NOT NULL,
        data MEDIUMTEXT NOT NULL,
        PRIMARY KEY (job_id, seq)
    ) $options");
};
