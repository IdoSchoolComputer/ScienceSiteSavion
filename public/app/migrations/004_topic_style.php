<?php
declare(strict_types=1);

use App\Content\TopicStyle;
use App\Db\Database;

/** Each topic gets a sticker colour and an icon (design B2). Existing topics get a guess from their name. */
return static function (Database $db): void {
    $has = static fn (string $column): bool => (int) $db->value(
        'SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
        ['topics', $column]
    ) > 0;
    if (!$has('icon')) {
        $db->exec("ALTER TABLE topics ADD COLUMN icon VARCHAR(20) NOT NULL DEFAULT ''");
    }
    if (!$has('color')) {
        $db->exec("ALTER TABLE topics ADD COLUMN color VARCHAR(10) NOT NULL DEFAULT ''");
    }
    // Only fill topics that have no style yet, so a re-run never changes a teacher's choice.
    foreach ($db->all("SELECT id, name FROM topics WHERE icon = '' OR color = '' ORDER BY position, id") as $index => $topic) {
        [$icon, $color] = TopicStyle::guess((string) $topic['name'], $index);
        $db->run(
            "UPDATE topics SET icon = IF(icon = '', ?, icon), color = IF(color = '', ?, color) WHERE id = ?",
            [$icon, $color, $topic['id']]
        );
    }
};
