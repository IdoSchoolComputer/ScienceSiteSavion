<?php
declare(strict_types=1);

use App\Db\Database;

return static function (Database $db): void {
    $options = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

    $db->exec("CREATE TABLE IF NOT EXISTS settings (
        name VARCHAR(64) NOT NULL PRIMARY KEY,
        value TEXT NOT NULL
    ) $options");

    $db->exec("CREATE TABLE IF NOT EXISTS sessions (
        id CHAR(64) NOT NULL PRIMARY KEY,
        data MEDIUMTEXT NOT NULL,
        updated_at INT UNSIGNED NOT NULL,
        KEY sessions_updated (updated_at)
    ) $options");

    $db->exec("CREATE TABLE IF NOT EXISTS login_attempts (
        bucket VARCHAR(80) NOT NULL PRIMARY KEY,
        failures INT UNSIGNED NOT NULL DEFAULT 0,
        locked_until INT UNSIGNED NOT NULL DEFAULT 0,
        updated_at INT UNSIGNED NOT NULL
    ) $options");

    $db->exec("CREATE TABLE IF NOT EXISTS grades (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        position INT NOT NULL DEFAULT 0,
        hidden TINYINT(1) NOT NULL DEFAULT 0,
        deleted_at DATETIME NULL,
        version INT UNSIGNED NOT NULL DEFAULT 1
    ) $options");

    $db->exec("CREATE TABLE IF NOT EXISTS topics (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        grade_id INT UNSIGNED NOT NULL,
        name VARCHAR(150) NOT NULL,
        description TEXT NOT NULL,
        position INT NOT NULL DEFAULT 0,
        hidden TINYINT(1) NOT NULL DEFAULT 0,
        deleted_at DATETIME NULL,
        version INT UNSIGNED NOT NULL DEFAULT 1,
        KEY topics_grade (grade_id, position)
    ) $options");

    $db->exec("CREATE TABLE IF NOT EXISTS items (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        topic_id INT UNSIGNED NOT NULL,
        type VARCHAR(10) NOT NULL,
        title VARCHAR(200) NOT NULL,
        description TEXT NOT NULL,
        data MEDIUMTEXT NOT NULL,
        status VARCHAR(10) NOT NULL DEFAULT 'draft',
        hidden TINYINT(1) NOT NULL DEFAULT 0,
        position INT NOT NULL DEFAULT 0,
        version INT UNSIGNED NOT NULL DEFAULT 1,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        published_at DATETIME NULL,
        deleted_at DATETIME NULL,
        KEY items_topic (topic_id, position),
        KEY items_recent (status, published_at)
    ) $options");

    $db->exec("CREATE TABLE IF NOT EXISTS files (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        stored_name VARCHAR(80) NOT NULL,
        original_name VARCHAR(255) NOT NULL,
        mime VARCHAR(100) NOT NULL,
        size INT UNSIGNED NOT NULL,
        sha256 CHAR(64) NOT NULL,
        created_at DATETIME NOT NULL,
        UNIQUE KEY files_stored (stored_name)
    ) $options");

    $db->exec("CREATE TABLE IF NOT EXISTS game_sources (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        html MEDIUMTEXT NOT NULL,
        size INT UNSIGNED NOT NULL,
        sha256 CHAR(64) NOT NULL,
        created_at DATETIME NOT NULL
    ) $options");
};
