<?php
declare(strict_types=1);

namespace App\Content;

use App\Db\Database;
use App\Settings;

/**
 * One clearly labelled sample game and sample summary, for trying the site. Added as drafts on
 * request, never by a deploy, and removed together with one click (to the recycle bin).
 * Which items are samples is kept in settings, so editing a sample does not lose track of it.
 */
final class Samples
{
    private const SETTING = 'sample_items';

    public function __construct(private Database $db, private Content $content, private Settings $settings)
    {
    }

    /** IDs of samples that are not in the recycle bin. @return list<int> */
    public function present(): array
    {
        $ids = json_decode((string) $this->settings->get(self::SETTING), true);
        if (!is_array($ids) || $ids === []) {
            return [];
        }
        $ids = array_values(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0));
        if ($ids === []) {
            return [];
        }
        $marks = implode(',', array_fill(0, count($ids), '?'));
        return array_map('intval', array_column(
            $this->db->all("SELECT id FROM items WHERE id IN ($marks) AND deleted_at IS NULL ORDER BY id", $ids),
            'id'
        ));
    }

    /** Adds both samples to a topic as drafts. False when samples already exist. */
    public function add(int $topicId): bool
    {
        if ($this->present() !== [] || !$this->content->topicExists($topicId)) {
            return false;
        }
        $ids = $this->db->transaction(fn (): array => [
            $this->content->addGame($topicId, 'דוגמה: משחק לניסיון', self::GAME, '', false),
            $this->content->addSummary($topicId, 'דוגמה: סיכום לניסיון', self::SUMMARY, false),
        ]);
        $this->settings->set(self::SETTING, json_encode($ids, JSON_THROW_ON_ERROR));
        return true;
    }

    /** Moves every sample to the recycle bin. @return int how many */
    public function remove(): int
    {
        $ids = $this->present();
        foreach ($ids as $id) {
            $this->content->remove('items', $id);
        }
        $this->settings->set(self::SETTING, '[]');
        return count($ids);
    }

    private const SUMMARY = [
        'abstract' => 'זה סיכום לדוגמה, כדי לראות איך סיכום נראה לתלמידים. אפשר למחוק אותו בלחיצה אחת.',
        'blocks' => [
            ['type' => 'heading', 'text' => 'איך בנוי סיכום', 'definition' => ''],
            ['type' => 'paragraph', 'text' => 'סיכום מורכב מחלקים. בכל חלק יש פסקאות, נקודות ומושגים.', 'definition' => ''],
            ['type' => 'bullet', 'text' => 'נקודה היא משפט קצר אחד.', 'definition' => ''],
            ['type' => 'bullet', 'text' => 'יחידות ונוסחאות מוצגות נכון: 230 V, H₂O.', 'definition' => ''],
            ['type' => 'term', 'text' => 'מושג', 'definition' => 'מילה חשובה וההסבר שלה.'],
        ],
    ];

    private const GAME = <<<'HTML'
<!doctype html>
<html lang="he" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>משחק לדוגמה</title>
<style>
body { font-family: system-ui, sans-serif; margin: 0; padding: 1.5rem; background: #fffbd1; color: #1c1c1c; text-align: center; }
button { font: inherit; font-size: 1.2rem; padding: .8rem 1.6rem; border: 0; border-radius: 2rem; background: #1f1f1c; color: #fff; cursor: pointer; margin: .3rem; }
.score { font-size: 3rem; font-weight: 800; margin: .5rem 0; }
</style>
</head>
<body>
<h1>משחק לדוגמה</h1>
<p>זה לא משחק אמיתי. הוא מראה איך משחק רץ באתר ואיך ההתקדמות נשמרת בדפדפן של התלמיד.</p>
<p class="score" id="score">0</p>
<button type="button" id="add">הוספת נקודה</button>
<button type="button" id="reset">איפוס</button>
<p>רעננו את הדף: הנקודות נשארות.</p>
<script>
var key = 'sample-score';
var score = Number(localStorage.getItem(key)) || 0;
function show() { document.getElementById('score').textContent = score; }
document.getElementById('add').addEventListener('click', function () { score += 1; localStorage.setItem(key, String(score)); show(); });
document.getElementById('reset').addEventListener('click', function () { score = 0; localStorage.removeItem(key); show(); });
show();
</script>
</body>
</html>
HTML;
}
