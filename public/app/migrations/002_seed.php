<?php
declare(strict_types=1);

use App\Content\Content;
use App\Db\Database;
use App\Slides\SlidesLink;

/** Starting content. Runs only on an empty database, so it never touches teacher content. */
return static function (Database $db): void {
    $db->transaction(static function () use ($db): void {
        if ((int) $db->value('SELECT COUNT(*) FROM grades') > 0) {
            return;
        }
        $content = new Content($db);
        $seed = [
            'כיתה ז' => [
                'המודל החלקיקי ותכונות החומר' => [
                    'המודל החלקיקי ותכונות החומר - מדריך לחזרה לכיתה ז' => '1EywiYQLEzdZuqL7SkRZ02VggYCIxk56iKAZz1DJEZak',
                ],
            ],
            'כיתה ח' => [
                'חזרה וסיכום' => [
                    "מדעים לכיתה ח' - סיכום מלא ללמידה עצמית" => '1kh-PijCWDZKIDKIgErRuYQv46NqQqMJLv46e05CKzVU',
                ],
                'התא' => [
                    'התא - מבנה, תפקוד וחלוקת התא - מדריך חזרה' => '1a1N7pYgVIjOOJOdN9keY7wnOttAMLuXrtewPxBOJFD8',
                ],
                'מערכות בגוף ומאזן מים' => [],
                'אנרגיה וחשמל' => [
                    "מדעים לכיתה ח' - אנרגיה וחשמל" => '1aaVhx4zmmLsrfNZPqGoacnNvnazai6CjZF-tcnkxQdI',
                ],
            ],
        ];
        $position = 0;
        foreach ($seed as $gradeName => $topics) {
            $db->run('INSERT INTO grades (name, position) VALUES (?, ?)', [$gradeName, ++$position]);
            $gradeId = $db->lastId();
            foreach ($topics as $topicName => $decks) {
                $topicId = $content->addTopic($gradeId, $topicName);
                foreach ($decks as $title => $slidesId) {
                    $link = SlidesLink::parse('https://docs.google.com/presentation/d/' . $slidesId . '/edit');
                    $content->addDeck($topicId, $title, $link, true);
                }
            }
        }
    });
};
