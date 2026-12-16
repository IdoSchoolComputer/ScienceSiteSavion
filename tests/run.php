<?php
declare(strict_types=1);

// Dependency-free test runner. Uses a throwaway database (SAVION_TEST_DB_*), wiped on each run.

use App\App;
use App\Auth\ArraySession;
use App\Config;
use App\Db\Database;
use App\Db\Migrator;
use App\ErrorLog;
use App\Http\Request;
use App\Slides\SlidesLink;
use App\Summaries\GeminiPrompts;
use App\Summaries\SummaryParser;
           
require dirname(__DIR__) . '/public/app/bootstrap.php';

$env = static fn (string $name, string $default): string => getenv($name) !== false ? (string) getenv($name) : $default;
$dbName = $env('SAVION_TEST_DB_NAME', 'savion_test');
if (!str_ends_with($dbName, '_test')) {
    exit("Refusing to wipe a database whose name does not end in _test.\n");
}
$db = Database::connect([
    'host' => $env('SAVION_TEST_DB_HOST', '127.0.0.1'),
    'port' => (int) $env('SAVION_TEST_DB_PORT', '3307'),
    'name' => $dbName,
    'user' => $env('SAVION_TEST_DB_USER', 'root'),
    'password' => $env('SAVION_TEST_DB_PASSWORD', ''),
]);
foreach ($db->all('SHOW TABLES') as $row) {
    $db->exec('DROP TABLE `' . array_values($row)[0] . '`');
}
$migrator = new Migrator($db, APP_DIR . '/migrations');
$migrator->migrate();

$passed = 0;
$failed = 0;
$check = static function (string $name, bool $ok) use (&$passed, &$failed): void {
    $ok ? $passed++ : $failed++;
    echo ($ok ? '  ok    ' : '  FAIL  ') . $name . "\n";
};

// --- Slides links
$id = '1a1N7pYgVIjOOJOdN9keY7wnOttAMLuXrtewPxBOJFD8';
$base = 'https://docs.google.com/presentation';
foreach ([
    "$base/d/$id/edit", "$base/d/$id/edit?usp=sharing", "$base/d/$id/edit#slide=id.p", "$base/d/$id/view",
    "$base/d/$id/preview", "$base/d/$id/present", "$base/d/$id", "$base/u/1/d/$id/edit",
    "https://docs.google.com/a/educ.org.il/presentation/d/$id/edit","docs.google.com/presentation/d/$id/edit", " \u{200F}$base/d/$id/edit\u{200E} ",
] as $link) {
    $check('accepts ' . $link, SlidesLink::parse($link)?->id === $id);
}
$published = SlidesLink::parse("$base/d/e/2PACX-1vTabcdefghijklmnopqrstuvwxyz/pub?start=false");
$check('accepts a published link', $published?->published === true && str_contains($published->embedUrl(), '/d/e/2PACX'));
foreach ([
    '', 'hello', "https://evil.example/presentation/d/$id/edit", "https://docs.google.com.evil.example/presentation/d/$id",
    "https://docs.google.com/document/d/$id/edit", "https://user@docs.google.com/presentation/d/$id",
    'javascript:alert(1)', "$base/d/short/edit",
] as $link) {
    $check('rejects ' . ($link === '' ? '(empty)' : $link), SlidesLink::parse($link) === null);
}

// --- Gemini summary parser (made-up sample replies, never real lesson content)
$clean = "=== סיכום ===\nכותרת: דוגמה\nתקציר: תקציר לדוגמה.\nחלק: חלק א\nפסקה: פסקה לדוגמה.\nנקודה: נקודה א\nמושג: מושג - הסבר\n=== סוף ===";
$r = SummaryParser::parse($clean);
$check('parser reads a clean reply', $r['title'] === 'דוגמה' && $r['abstract'] === 'תקציר לדוגמה.' && count($r['blocks']) === 4
    && $r['blocks'][3] === ['type' => 'term', 'text' => 'מושג', 'definition' => 'הסבר'] && $r['unrecognized'] === [] && $r['outside'] === []
    && SummaryParser::problems($r['title'], $r['blocks']) === []);
$messy = "בטח! הנה הסיכום:\n\n```\n=== סיכום ===\r\n**כותרת:** דוגמה\n\u{200F}תקציר: שורה ראשונה\nשורה שנייה\n\n## חלק: חלק א\n1. פסקה: פסקה.\n- נקודה: א\n* **נקודה**: ב\n2) מושג: אנרגיה – יכולת לבצע עבודה\nמושג：חום — אנרגיה שעוברת\n=== סוף ===\n```\nבהצלחה! 😊";
$r = SummaryParser::parse($messy);
$check('parser strips fences, bold, headings, numbering and bullets', $r['title'] === 'דוגמה' && array_column($r['blocks'], 'type') === ['heading', 'paragraph', 'bullet', 'bullet', 'term', 'term']);
$check('a label with its text on the next line is joined', SummaryParser::parse("פסקה:\nהטקסט")['blocks'][0]['text'] === 'הטקסט');
$check('parser joins a wrapped line', $r['abstract'] === 'שורה ראשונה שורה שנייה');
$check('parser handles other dashes and colons', $r['blocks'][4]['definition'] === 'יכולת לבצע עבודה' && $r['blocks'][5] === ['type' => 'term', 'text' => 'חום', 'definition' => 'אנרגיה שעוברת']);
$check('chatbot sentences around the markers are kept aside, not dropped', $r['outside'] === ['בטח! הנה הסיכום:', 'בהצלחה! 😊'] && $r['unrecognized'] === []);
$check('messy reply has no problems', SummaryParser::problems($r['title'], $r['blocks'], $r['unrecognized']) === []);
$r = SummaryParser::parse("כותרת: בלי סימונים\nפסקה: טקסט\n\nשורה בלי תווית\nמושג: מים - H₂O");
$check('works without markers; a stray line is shown, not guessed', count($r['blocks']) === 2 && $r['unrecognized'] === ['שורה בלי תווית'] && $r['blocks'][1]['definition'] === 'H₂O');
$check('a line after a term without explanation is not glued to it', SummaryParser::parse("מושג: נתיך\nשורה מוזרה")['unrecognized'] === ['שורה מוזרה']);
$check('a line after a section heading is not glued to it', SummaryParser::parse("חלק: א\nשורה")['unrecognized'] === ['שורה']);
$check('a hyphen inside a word is not a term separator', SummaryParser::parse("מושג: תת-אטומי - קטן מאטום")['blocks'][0] === ['type' => 'term', 'text' => 'תת-אטומי', 'definition' => 'קטן מאטום']);
$broken = SummaryParser::parse("=== סיכום ===\nתקציר: בלי כותרת\nחלק: א\nפסקה:\nמושג: מושג בלי הסבר\nחלק:\nכותרת: מאוחרת\nכותרת: שנייה\nסתם שורה\n=== סוף ===");
$problems = array_column(SummaryParser::problems($broken['title'], $broken['blocks'], $broken['unrecognized']), 'text');
$check('broken reply: missing text is named by type and number', in_array('בפסקה 1 אין טקסט.', $problems, true) && in_array('בחלק 2 אין טקסט.', $problems, true));
$check('broken reply: term without definition is explained', in_array('במושג 1 חסר הסבר. כותבים: מושג - הסבר.', $problems, true));
$check('broken reply: a second title is not merged', $broken['title'] === 'מאוחרת' && in_array('כותרת: שנייה', $broken['unrecognized'], true));
$noTitle = SummaryParser::problems('', [], []);
$check('empty reply: no title and no content are reported', count($noTitle) === 2 && str_contains($noTitle[0]['text'], 'כותרת'));
$fix = SummaryParser::correctionRequest(SummaryParser::problems($broken['title'], $broken['blocks'], $broken['unrecognized']), $broken['unrecognized']);
$check('correction request lists each problem and stray line for Gemini', str_contains($fix, 'בפסקה 1 אין טקסט.') && str_contains($fix, '"סתם שורה"') && !str_contains($fix, 'טקסט שלא זוהה'));
$prompt = GeminiPrompts::summary('כיתה ח', 'התא', 'short', 'basic');
$check('summary prompt is filled in and shows the exact format', str_contains($prompt, 'כיתה: כיתה ח') && str_contains($prompt, 'נושא: התא') && str_contains($prompt, '=== סיכום ===')
    && str_contains($prompt, 'חומר השיעור:'));
$example = substr($prompt, strpos($prompt, "\n=== סיכום ===") + 1);
$example = SummaryParser::parse(substr($example, 0, strpos($example, '=== סוף ===') + strlen('=== סוף ===')));
$check('the example inside the prompt parses cleanly', $example['title'] === 'התא' && SummaryParser::problems($example['title'], $example['blocks']) === []);
$check('game prompt is filled in', str_contains(GeminiPrompts::game('כיתה ז', 'חומרים'), 'נושא: חומרים'));
$check('units and formulas are isolated left to right, and escaped', text_with_ltr('ב-5 V ו-H₂O <b>') === 'ב-<bdi dir="ltr">5 V</bdi> ו-<bdi dir="ltr">H₂O</bdi> &lt;<bdi dir="ltr">b</bdi>&gt;');

// --- Migrations and seed
$check('four decks seeded', (int) $db->value("SELECT COUNT(*) FROM items WHERE type = 'deck'") === 4);
$migrator->migrate();
$check('migrating again changes nothing', (int) $db->value('SELECT COUNT(*) FROM items') === 4);

// --- Login and permissions
$uploadsDir = sys_get_temp_dir() . '/savion-test-uploads-' . bin2hex(random_bytes(4));
$config = new Config(['setup_key' => 'test-setup-key-0123456789', 'require_https' => false, 'uploads_dir' => $uploadsDir]);
$session = new ArraySession();
$app = new App($config, $db, $session);
$get = static fn (string $path) => $app->handle(new Request('GET', $path, server: ['REMOTE_ADDR' => '10.0.0.1']));
$post = static fn (string $path, array $data, string $ip = '10.0.0.1') => $app->handle(
    new Request('POST', $path, post: $data, server: ['REMOTE_ADDR' => $ip])
);
$token = static fn (): string => (string) $session->get('csrf');
$topicId = (int) $db->value('SELECT MIN(id) FROM topics');
$deck = ['link' => "$base/d/$id/edit", 'title' => 'בדיקה', 'topic' => (string) $topicId, 'action' => 'draft'];
$count = static fn (): int => (int) $db->value('SELECT COUNT(*) FROM items WHERE deleted_at IS NULL');

$check('admin redirects to setup before a password exists', ($get('/admin')->headers['Location'] ?? '') === '/admin/setup');
$get('/admin/setup');
$password = bin2hex(random_bytes(8));
$setup = ['csrf' => $token(), 'password' => $password, 'confirm' => $password];
$post('/admin/setup', $setup + ['setup_key' => 'wrong']);
$check('setup needs the setup key', $db->value("SELECT COUNT(*) FROM settings WHERE name = 'password_hash'") == 0);
$post('/admin/setup', $setup + ['setup_key' => 'test-setup-key-0123456789']);
$hash = (string) $db->value("SELECT value FROM settings WHERE name = 'password_hash'");
$check('password stored only as a hash', password_verify($password, $hash) && $hash !== $password);
$check('setup locks afterwards', $get('/admin/setup')->status === 404);

$post('/admin/deck', $deck + ['csrf' => $token()]);
$check('cannot add content without login', $count() === 4);
$post('/admin/login', ['csrf' => 'bad', 'password' => $password]);
$check('login needs a CSRF token', $session->get('auth') === null);
$post('/admin/login', ['csrf' => $token(), 'password' => $password]);
$check('correct password signs in', $get('/admin')->status === 200);
$check('adding without CSRF fails', $post('/admin/deck', $deck)->status === 403 && $count() === 4);
$post('/admin/deck', $deck + ['csrf' => $token()]);
$check('adding with login and CSRF works', $count() === 5);
$draft = (int) $db->value('SELECT MAX(id) FROM items');
$check('students do not see drafts', !str_contains($get("/topic/$topicId")->body, 'בדיקה'));
$post('/admin/item/publish', ['csrf' => $token(), 'id' => (string) $draft]);
$check('students see published items', str_contains($get("/topic/$topicId")->body, 'בדיקה'));
$post('/admin/item/delete', ['csrf' => $token(), 'id' => (string) $draft]);
$check('students do not see deleted items', !str_contains($get("/topic/$topicId")->body, 'בדיקה'));
$post('/admin/topic', ['csrf' => $token(), 'grade' => (string) $db->value('SELECT MIN(id) FROM grades'), 'name' => '<script>x</script>']);
$home = $get('/')->body;
$check('new topic appears, escaped', str_contains($home, '&lt;script&gt;x') && !str_contains($home, '<script>x'));

// --- HTML games (a made-up hostile sample, never a real game)
$sample = "<!doctype html><html lang=\"he\" dir=\"rtl\"><body>שלום</body><script>try{window.top.location='https://evil.example'}catch(e){}\n"
    . "var s='</script><script>alert(1)</script>';alert('x');</script></html>";
$upload = static function (string $html, array $fields = []) use ($app, $token, $topicId): \App\Http\Response {
    $tmp = tempnam(sys_get_temp_dir(), 'game');
    file_put_contents($tmp, $html);
    $fields += ['csrf' => $token(), 'title' => 'משחק בדיקה', 'topic' => (string) $topicId, 'group' => 'test'];
    $files = ['file' => ['name' => 'g.html', 'tmp_name' => $tmp, 'error' => UPLOAD_ERR_OK, 'size' => strlen($html)]];
    return $app->handle(new Request('POST', '/admin/game', post: $fields, server: ['REMOTE_ADDR' => '10.0.0.1'], files: $files));
};
$games = static fn (): int => (int) $db->value("SELECT COUNT(*) FROM items WHERE type = 'game'");
$check('game form opens for teachers', $get('/admin/game')->status === 200);
$check('empty upload is refused', $app->handle(new Request('POST', '/admin/game', post: ['csrf' => $token(), 'title' => 'x', 'topic' => (string) $topicId], server: ['REMOTE_ADDR' => '10.0.0.1']))->status === 200 && $games() === 0);
$upload("\xff\xfe not utf8");
$check('non-UTF-8 file is refused', $games() === 0);
$upload(str_repeat('a', 1048577));
$check('file over 1 MB is refused', $games() === 0);
$upload($sample, ['group' => 'Bad Group!']);
$check('bad group name is refused', $games() === 0);
$upload($sample);
$check('valid game is saved', $games() === 1);
$gameId = (int) $db->value("SELECT MAX(id) FROM items WHERE type = 'game'");
$check('game is saved as a draft', $db->value('SELECT status FROM items WHERE id = ?', [$gameId]) === 'draft');
$check('upload warns about alert and navigation habits', str_contains($get('/admin')->body, 'alert'));
$check('draft game opens for a teacher with no-store', $get("/game/$gameId")->status === 200 && ($get("/game/$gameId")->headers['Cache-Control'] ?? '') === 'no-store');
$check('draft game is not listed for students', !str_contains($get("/topic/$topicId")->body, "/game/$gameId"));
$visitor = new ArraySession();
$student = (new App($config, $db, $visitor))->handle(new Request('GET', "/game/$gameId", server: ['REMOTE_ADDR' => '10.0.0.2']));
$check('draft game does not open for a student', $student->status === 404);
$check('looking at a game starts no session for a student', $visitor->data === []);
$post('/admin/item/publish', ['csrf' => $token(), 'id' => (string) $gameId]);
$player = $get("/game/$gameId");
$csp = $player->headers['Content-Security-Policy'] ?? '';
$check('player has its own strict policy', str_contains($csp, "connect-src 'none'") && str_contains($csp, "frame-src 'none'") && str_contains($csp, "frame-ancestors 'self'") && !str_contains($csp, 'nonce'));
$check('player frame is sandboxed without same-origin', str_contains($player->body, 'sandbox="allow-scripts allow-downloads"') && !str_contains($player->body, 'allow-same-origin'));
$check('game source cannot close the data block', substr_count($player->body, '</script>') === 2 && str_contains($player->body, '</script'));
$check('Hebrew is not escaped into bloat', str_contains($player->body, 'שלום'));
$topicPage = $get("/topic/$topicId")->body;
$check('topic page offers the game behind a start button', str_contains($topicPage, 'data-start="' . $gameId . '"') && str_contains($topicPage, 'href="/game/' . $gameId . '"') && str_contains($topicPage, 'התחלת המשחק'));
$check('topic page does not load the game until asked', !str_contains($topicPage, 'src="/game/') && !str_contains($topicPage, '<iframe class="game"'));
$check('topic page still allows its own frames', str_contains($get("/topic/$topicId")->headers['Content-Security-Policy'] ?? '', "frame-src 'self' https://docs.google.com"));
// Replacing a game's file in place, from its edit page
$gameRow = static fn (): array => $db->one('SELECT title, status, position, version, data FROM items WHERE id = ?', [$gameId]);
$replace = static function (string $html, array $fields = [], ?App $as = null) use ($app, $token, $topicId, $gameId, $gameRow): \App\Http\Response {
    $tmp = tempnam(sys_get_temp_dir(), 'game');
    file_put_contents($tmp, $html);
    $fields += ['csrf' => $token(), 'id' => (string) $gameId, 'title' => 'משחק בדיקה', 'topic' => (string) $topicId, 'group' => 'test',
        'version' => (string) $gameRow()['version']];
    $files = ['file' => ['name' => 'g.html', 'tmp_name' => $tmp, 'error' => UPLOAD_ERR_OK, 'size' => strlen($html)]];
    return ($as ?? $app)->handle(new Request('POST', '/admin/item', post: $fields, server: ['REMOTE_ADDR' => '10.0.0.1'], files: $files));
};
$editPage = $app->handle(new Request('GET', '/admin/item', query: ['id' => (string) $gameId], server: ['REMOTE_ADDR' => '10.0.0.1']))->body;
$check('game edit page offers a new file', str_contains($editPage, 'enctype="multipart/form-data"') && str_contains($editPage, 'החלפת קובץ המשחק'));
$post('/admin/item/duplicate', ['csrf' => $token(), 'id' => (string) $gameId]);
$gameCopy = (int) $db->value("SELECT MAX(id) FROM items WHERE type = 'game'");
$before = $gameRow();
$replace("\xff\xfe not utf8");
$check('a bad replacement file is refused and the game is unchanged', $gameRow() == $before && str_contains($get("/game/$gameId")->body, 'שלום'));
$replace(str_repeat('a', 1048577));
$check('a replacement over 1 MB is refused', $gameRow() == $before);
$replace('<!doctype html><html lang="he" dir="rtl"><body>גרסה שתיים</body></html>', ['csrf' => 'bad']);
$check('replacing a game needs CSRF', $gameRow() == $before);
$replace('<!doctype html><html lang="he" dir="rtl"><body>גרסה שתיים</body></html>', [], new App($config, $db, new ArraySession()));
$check('signed-out visitors cannot replace a game', $gameRow() == $before);
$stale = $replace('<!doctype html><html lang="he" dir="rtl"><body>גרסה שתיים</body></html>', ['version' => (string) ((int) $before['version'] - 1)]);
$check('a stale replacement is held back and asks for the file again', $gameRow() == $before && str_contains($stale->body, 'לבחור שוב'));
$replace('<!doctype html><html lang="he" dir="rtl"><body>גרסה שתיים</body></html>');
$after = $gameRow();
$check('a new file replaces the game in place', str_contains($get("/game/$gameId")->body, 'גרסה שתיים') && !str_contains($get("/game/$gameId")->body, 'שלום')
    && $after['status'] === 'published' && $after['position'] === $before['position'] && $after['title'] === $before['title']
    && (json_decode($after['data'], true)['group'] ?? '') === 'test');
$check('teachers are told students see the new version now', str_contains($get('/admin')->body, 'התלמידים כבר רואים'));
$check('a copy made before keeps the old game', str_contains($get("/game/$gameCopy")->body, 'שלום'));
$check('the old game source is kept', (int) $db->value('SELECT COUNT(*) FROM game_sources WHERE html LIKE ?', ['%שלום%']) >= 1);
$post('/admin/item', ['csrf' => $token(), 'id' => (string) $gameId, 'title' => 'משחק בדיקה', 'topic' => (string) $topicId, 'group' => 'test', 'version' => (string) $after['version']]);
$check('saving without a file keeps the game', str_contains($get("/game/$gameId")->body, 'גרסה שתיים'));
$post('/admin/item/delete', ['csrf' => $token(), 'id' => (string) $gameCopy]);
$post('/admin/item/delete', ['csrf' => $token(), 'id' => (string) $gameId]);
$check('deleted game does not play', $get("/game/$gameId")->status === 404);
$other = (int) $db->value('SELECT MAX(id) FROM topics');
$upload($sample, ['title' => 'א', 'topic' => (string) $topicId]);
$upload($sample, ['title' => 'ב', 'topic' => (string) $other]);
foreach ($db->all("SELECT id FROM items WHERE type = 'game' AND deleted_at IS NULL") as $row) {
    $post('/admin/item/publish', ['csrf' => $token(), 'id' => (string) $row['id']]);
}
$modules = $get("/topic/$topicId")->body;
$check('games in one group get module links to the live topics', str_contains($modules, 'class="modules"') && str_contains($modules, 'href="/topic/' . $other . '"'));
$check('module bar lists the slides link', str_contains($modules, 'href="#decks"'));
// --- Summaries in the admin and for students
$summaryCount = static fn (): int => (int) $db->value("SELECT COUNT(*) FROM items WHERE type = 'summary'");
$check('summary start screen shows a filled prompt', str_contains($app->handle(new Request('GET', '/admin/summary', query: ['topic' => (string) $topicId], server: ['REMOTE_ADDR' => '10.0.0.1']))->body, 'העתקת הנחיה ל-Gemini'));
$check('game screen shows a filled prompt', str_contains($get('/admin/game')->body, 'game-prompt'));
$imported = $post('/admin/summary', ['csrf' => $token(), 'op' => 'import', 'topic' => (string) $topicId, 'text' => $messy]);
$check('import shows editable cards without saving', $imported->status === 200 && substr_count($imported->body, 'class="block-card') === 6 && $summaryCount() === 0);
$check('import shows the chatbot text it left out', str_contains($imported->body, 'בטח! הנה הסיכום:'));
$brokenScreen = $post('/admin/summary', ['csrf' => $token(), 'op' => 'import', 'topic' => (string) $topicId, 'text' => "פסקה:\n\nסתם שורה"]);
$check('broken import lists Hebrew problems and a correction request', str_contains($brokenScreen->body, 'חסרה כותרת לסיכום.') && str_contains($brokenScreen->body, 'בפסקה 1 אין טקסט.') && str_contains($brokenScreen->body, 'id="correction"'));
$form = ['csrf' => $token(), 'id' => '0', 'version' => '0', 'title' => 'סיכום <script>x</script>', 'abstract' => 'ב-5 V',
    'topic' => (string) $topicId, 'unrecognized' => '',
    'blocks' => [['type' => 'heading', 'text' => 'חלק'], ['type' => 'paragraph', 'text' => 'פסקה <img src=x onerror=alert(1)>'], ['type' => 'script', 'text' => 'זדוני'], ['type' => 'term', 'text' => 'מושג', 'definition' => 'הסבר']]];
$added = $post('/admin/summary', ['op' => 'add:bullet'] + $form);
$check('adding a card only changes the form', substr_count($added->body, 'class="block-card') === 4 && $summaryCount() === 0);
$check('unknown block types are dropped by the server', !str_contains($added->body, 'זדוני'));
$check('saving with stray text is refused', $post('/admin/summary', ['op' => 'draft', 'unrecognized' => 'משהו'] + $form)->status === 200 && $summaryCount() === 0);
$check('saving without CSRF fails', $post('/admin/summary', ['op' => 'publish', 'csrf' => 'bad'] + $form)->status === 403 && $summaryCount() === 0);
$post('/admin/summary', ['op' => 'draft'] + $form);
$summaryId = (int) $db->value("SELECT MAX(id) FROM items WHERE type = 'summary'");
$check('summary is saved as a draft', $summaryCount() === 1 && $db->value('SELECT status FROM items WHERE id = ?', [$summaryId]) === 'draft');
$check('students cannot open a draft summary', $get("/summary/$summaryId")->status === 404 && !str_contains($get("/topic/$topicId")->body, "/summary/$summaryId"));
$post('/admin/item/publish', ['csrf' => $token(), 'id' => (string) $summaryId]);
$page = $get("/summary/$summaryId")->body;
$check('published summary shows for students, escaped', str_contains($page, 'פסקה &lt;') && !str_contains($page, '<img src=x') && !str_contains($page, '<script>x') && !str_contains($page, '<script>x'));
$check('summary isolates units', str_contains($page, '<bdi dir="ltr">5 V</bdi>'));
$check('topic page lists the summary', str_contains($get("/topic/$topicId")->body, 'href="/summary/' . $summaryId . '"'));
$check('edit link for a summary opens its editor', ($get('/admin/item?id=' . $summaryId)->headers['Location'] ?? '') === '/admin/summary?id=' . $summaryId
    || ($app->handle(new Request('GET', '/admin/item', query: ['id' => (string) $summaryId], server: ['REMOTE_ADDR' => '10.0.0.1']))->headers['Location'] ?? '') === '/admin/summary?id=' . $summaryId);
$sv = (int) $db->value('SELECT version FROM items WHERE id = ?', [$summaryId]);
$post('/admin/summary', ['op' => 'publish', 'id' => (string) $summaryId, 'version' => (string) $sv, 'title' => 'סיכום מעודכן'] + $form);
$check('editing a summary saves it', $db->value('SELECT title FROM items WHERE id = ?', [$summaryId]) === 'סיכום מעודכן');
$staleSummary = $post('/admin/summary', ['op' => 'publish', 'id' => (string) $summaryId, 'version' => (string) $sv, 'title' => 'ישן'] + $form);
$check('a stale summary edit warns instead of overwriting', str_contains($staleSummary->body, 'מישהו אחר שמר') && $db->value('SELECT title FROM items WHERE id = ?', [$summaryId]) === 'סיכום מעודכן');
$post('/admin/summary', ['op' => 'force-publish', 'id' => (string) $summaryId, 'version' => (string) $sv, 'title' => 'ישן'] + $form);
$check('teacher can still choose to overwrite', $db->value('SELECT title FROM items WHERE id = ?', [$summaryId]) === 'ישן');

// --- Links and files
$resource = static function (array $fields, ?array $file = null) use ($app, $token, $topicId): \App\Http\Response {
    $files = [];
    if ($file !== null) {
        $tmp = tempnam(sys_get_temp_dir(), 'up');
        file_put_contents($tmp, $file[1]);
        $files = ['file' => ['name' => $file[0], 'tmp_name' => $tmp, 'error' => UPLOAD_ERR_OK, 'size' => strlen($file[1])]];
    }
    $fields += ['csrf' => $token(), 'title' => 'משאב', 'topic' => (string) $topicId, 'url' => '', 'action' => 'publish'];
    return $app->handle(new Request('POST', '/admin/link', post: $fields, server: ['REMOTE_ADDR' => '10.0.0.1'], files: $files));
};
$resources = static fn (): int => (int) $db->value("SELECT COUNT(*) FROM items WHERE type IN ('link', 'file')");
$png = "\x89PNG\r\n\x1A\n" . str_repeat("\0", 32);
$check('link form opens', $get('/admin/link')->status === 200 && str_contains($get('/admin/link')->body, 'בחירת קובץ'));
foreach (['javascript:alert(1)', 'http://example.com', 'https://user:pw@example.com', 'example.com'] as $bad) {
    $resource(['url' => $bad]);
}
$check('only plain https links are accepted', $resources() === 0);
$check('a Slides link is sent to the deck form', str_contains($resource(['url' => "$base/d/$id/edit"])->body, 'הוסיפו אותו מ&quot;מצגת&quot;') && $resources() === 0);
$resource(['url' => 'https://example.com/a?b=1&c="x"', 'title' => 'אתר <b>']);
$linkId = (int) $db->value("SELECT MAX(id) FROM items WHERE type = 'link'");
$topicBody = $get("/topic/$topicId")->body;
$check('published link shows on the topic page, escaped', str_contains($topicBody, 'href="https://example.com/a?b=1&amp;c=&quot;x&quot;"') && str_contains($topicBody, 'noopener noreferrer') && !str_contains($topicBody, 'אתר <b>'));
$resource(['title' => 'תמונה'], ['a.png', "<?php echo 'x'; ?>"]);
$check('a PHP file named .png is refused', $resources() === 1 && count(glob($uploadsDir . '/files/*') ?: []) === 0);
$resource(['title' => 'תמונה'], ['a.pdf', $png]);
$check('content must match the file name', $resources() === 1);
$resource(['title' => 'תמונה'], ['a.html', '<html>']);
$check('other types are refused', $resources() === 1);
$check('link and file together are refused', str_contains($resource(['url' => 'https://example.com'], ['a.png', $png])->body, 'לא את שניהם'));
$resource(['title' => 'תמונה', 'action' => 'draft'], ["../../תמונה\u{202E}.png", $png]);
$fileItem = (int) $db->value("SELECT MAX(id) FROM items WHERE type = 'file'");
$stored = $db->one('SELECT * FROM files ORDER BY id DESC LIMIT 1');
$check('file is saved under a random name, outside the web', $stored !== null && preg_match('/^[0-9a-f]{32}\.png$/', $stored['stored_name']) === 1
    && is_file($uploadsDir . '/files/' . $stored['stored_name']) && is_file($uploadsDir . '/.htaccess'));
$check('original name is kept without paths or direction marks', $stored['original_name'] === 'תמונה.png');
$student = static fn (string $path) => (new App($config, $db, new ArraySession()))->handle(new Request('GET', $path, server: ['REMOTE_ADDR' => '10.0.0.5']));
$check('students cannot open a draft file', $student("/file/$fileItem")->status === 404);
$check('a teacher can preview a draft file', $get("/file/$fileItem")->status === 200 && ($get("/file/$fileItem")->headers['Cache-Control'] ?? '') === 'no-store');
$post('/admin/item/publish', ['csrf' => $token(), 'id' => (string) $fileItem]);
$served = $student("/file/$fileItem");
$check('published file is served with its type, nosniff and a locked policy', $served->status === 200 && $served->body === $png
    && $served->headers['Content-Type'] === 'image/png' && ($served->headers['X-Content-Type-Options'] ?? '') === 'nosniff'
    && str_contains($served->headers['Content-Security-Policy'] ?? '', 'sandbox'));
$check('topic page shows the image', str_contains($get("/topic/$topicId")->body, 'src="/file/' . $fileItem . '"'));
$check('a deck item is not served as a file', $get('/file/' . $deckIdForFiles = (int) $db->value("SELECT MIN(id) FROM items WHERE type = 'deck'"))->status === 404);
$post('/admin/item/delete', ['csrf' => $token(), 'id' => (string) $fileItem]);
$check('deleted file is not served', $student("/file/$fileItem")->status === 404 && $get("/file/$fileItem")->status === 404);
$check('file upload needs CSRF', $resource(['csrf' => 'bad', 'title' => 'x'], ['b.png', $png])->status === 403);
$check('uploads folder is blocked in .htaccess', str_contains((string) file_get_contents(dirname(__DIR__) . '/public/.htaccess'), 'RewriteRule ^(app|config|uploads)(/|$) - [F,L]'));

// --- Image blocks in summaries (added in the editor only)
$filesCount = static fn (): int => (int) $db->value('SELECT COUNT(*) FROM files');
$imgForm = ['csrf' => $token(), 'id' => '0', 'version' => '0', 'title' => 'סיכום עם תמונה', 'abstract' => '', 'topic' => (string) $topicId,
    'unrecognized' => '', 'blocks' => [['type' => 'paragraph', 'text' => 'טקסט']]];
$summaryPost = static function (array $fields, ?array $file = null, ?App $as = null) use ($app): \App\Http\Response {
    $files = [];
    if ($file !== null) {
        $tmp = tempnam(sys_get_temp_dir(), 'img');
        file_put_contents($tmp, $file[1]);
        $files = ['file' => ['name' => $file[0], 'tmp_name' => $tmp, 'error' => UPLOAD_ERR_OK, 'size' => strlen($file[1])]];
    }
    return ($as ?? $app)->handle(new Request('POST', '/admin/summary', post: $fields, server: ['REMOTE_ADDR' => '10.0.0.1'], files: $files));
};
$check('the summary editor takes images', str_contains($summaryPost(['op' => 'check'] + $imgForm)->body, 'enctype="multipart/form-data"')
    && str_contains($summaryPost(['op' => 'check'] + $imgForm)->body, 'value="add:image"'));
$filesBefore = $filesCount();
$check('adding an image without a file asks for one', str_contains($summaryPost(['op' => 'add:image'] + $imgForm)->body, 'בחרו תמונה'));
$check('a PDF is refused as a summary image', str_contains($summaryPost(['op' => 'add:image'] + $imgForm, ['a.pdf', "%PDF-1.4\n%%EOF"])->body, 'רק תמונה') && $filesCount() === $filesBefore);
$check('a PHP file named .png is refused as a summary image', str_contains($summaryPost(['op' => 'add:image'] + $imgForm, ['a.png', '<?php echo 1;'])->body, 'רק תמונה') && $filesCount() === $filesBefore);
$check('adding an image needs CSRF', $summaryPost(['op' => 'add:image', 'csrf' => 'bad'] + $imgForm, ['a.png', $png])->status === 403 && $filesCount() === $filesBefore);
$check('signed-out visitors cannot add an image', $summaryPost(['op' => 'add:image'] + $imgForm, ['a.png', $png], new App($config, $db, new ArraySession()))->status !== 200 && $filesCount() === $filesBefore);
$withImage = $summaryPost(['op' => 'add:image'] + $imgForm, ['a.png', $png]);
$imageFile = (int) $db->value('SELECT MAX(id) FROM files');
$check('an image is stored and added as a card with a preview', $filesCount() === $filesBefore + 1 && substr_count($withImage->body, 'class="block-card') === 2
    && str_contains($withImage->body, 'src="/admin/summary/image?file=' . $imageFile . '"') && str_contains($withImage->body, 'התמונה נוספה'));
$imgForm['blocks'][] = ['type' => 'image', 'text' => '', 'file_id' => (string) $imageFile];
$summariesBefore = $summaryCount();
$noAlt = $summaryPost(['op' => 'publish'] + $imgForm);
$check('an image without a description is not saved', $summaryCount() === $summariesBefore && str_contains($noAlt->body, 'בתמונה 1 חסר תיאור'));
$check('image problems are not sent to Gemini', !str_contains($noAlt->body, 'id="correction"'));
$pdfFile = (int) $db->value("SELECT MIN(id) FROM files WHERE mime = 'application/pdf'");
$hostile = $imgForm; $hostile['blocks'][1] = ['type' => 'image', 'text' => 'תיאור', 'file_id' => (string) ($pdfFile ?: 999999)];
$check('an image block cannot point at a PDF or a missing file', str_contains($summaryPost(['op' => 'publish'] + $hostile)->body, 'בתמונה 1 חסר קובץ') && $summaryCount() === $summariesBefore);
$hostile['blocks'][1]['file_id'] = '999999';
$check('an image block cannot point at a file that does not exist', str_contains($summaryPost(['op' => 'publish'] + $hostile)->body, 'בתמונה 1 חסר קובץ') && $summaryCount() === $summariesBefore);
$picked = $summaryPost(['op' => 'publish'] + $imgForm, ['b.png', $png]);
$check('a picked image is added even when another button is pressed', $summaryCount() === $summariesBefore && substr_count($picked->body, 'class="block-card') === 3);
$imgForm['blocks'][1]['text'] = 'תרשים של תא עם <b>גרעין</b>';
$summaryPost(['op' => 'publish'] + $imgForm);
$imgSummary = (int) $db->value("SELECT MAX(id) FROM items WHERE type = 'summary'");
$storedBlocks = json_decode((string) $db->value('SELECT data FROM items WHERE id = ?', [$imgSummary]), true)['blocks'];
$check('a summary with an image is saved', $summaryCount() === $summariesBefore + 1 && $storedBlocks[1] === ['type' => 'image', 'text' => 'תרשים של תא עם <b>גרעין</b>', 'definition' => '', 'file_id' => $imageFile]);
$imgPage = $get("/summary/$imgSummary")->body;
$check('students see the image with its description, escaped', str_contains($imgPage, 'src="/summary/' . $imgSummary . '/image/' . $imageFile . '"')
    && str_contains($imgPage, 'alt="תרשים של תא עם &lt;b&gt;גרעין&lt;/b&gt;"') && !str_contains($imgPage, '<b>גרעין'));
$served = $get("/summary/$imgSummary/image/$imageFile");
$check('the summary image is served with a policy that runs nothing', $served->status === 200 && ($served->headers['Content-Type'] ?? '') === 'image/png'
    && str_contains($served->headers['Content-Security-Policy'] ?? '', 'sandbox'));
$check('a summary does not serve files it does not use', $get("/summary/$imgSummary/image/" . ($pdfFile ?: 1))->status === 404 && $get("/summary/$summaryId/image/$imageFile")->status === 404);
$check('the editor preview serves images to teachers only', $app->handle(new Request('GET', '/admin/summary/image', query: ['file' => (string) $imageFile], server: ['REMOTE_ADDR' => '10.0.0.1']))->status === 200
    && $app->handle(new Request('GET', '/admin/summary/image', query: ['file' => (string) ($pdfFile ?: 999999)], server: ['REMOTE_ADDR' => '10.0.0.1']))->status === 404
    && ((new App($config, $db, new ArraySession()))->handle(new Request('GET', '/admin/summary/image', query: ['file' => (string) $imageFile], server: ['REMOTE_ADDR' => '10.0.0.2']))->headers['Location'] ?? '') === '/admin/login');
$post('/admin/item/hide', ['csrf' => $token(), 'id' => (string) $imgSummary]);
$check('a hidden summary does not serve its image', $get("/summary/$imgSummary/image/$imageFile")->status === 404);
$post('/admin/item/show', ['csrf' => $token(), 'id' => (string) $imgSummary]);
$check('reopening a summary keeps its image card', str_contains($app->handle(new Request('GET', '/admin/summary', query: ['id' => (string) $imgSummary], server: ['REMOTE_ADDR' => '10.0.0.1']))->body, 'name="blocks[1][file_id]" value="' . $imageFile . '"'));

// --- Search, recently added, grade page
$search = static fn (string $q) => $app->handle(new Request('GET', '/search', query: ['q' => $q], server: ['REMOTE_ADDR' => '10.0.0.1']))->body;
$searchItems = static fn (string $q): array => array_column((new \App\Content\Content($db))->search($q)['items'], 'id');
$check('search finds a topic by name', str_contains($search('התא'), 'href="/topic/'));
$check('search finds words inside summary text', in_array($summaryId, $searchItems('מושג הסבר'), true));
$check('search needs every word', $searchItems('מושג מילהשלאקיימת') === []);
$check('search treats % and _ as plain text', $searchItems('%%') === [] && $searchItems('__') === []);
$draftSummary = (int) $db->value("SELECT id FROM items WHERE type = 'summary' LIMIT 1");
$db->run("UPDATE items SET status = 'draft' WHERE id = ?", [$draftSummary]);
$check('search hides draft summaries', !in_array($draftSummary, $searchItems('מושג הסבר'), true));
$db->run("UPDATE items SET status = 'published' WHERE id = ?", [$draftSummary]);
$check('search page escapes the query', str_contains($search('<b>x'), '&lt;b&gt;x') && !str_contains($search('<b>x'), '<b>x'));
$check('empty search explains what to do', str_contains($search(''), 'כתבו מילה'));
$home = $get('/')->body;
$check('home lists recently added materials with a search box', str_contains($home, 'נוספו לאחרונה') && str_contains($home, 'href="/summary/' . $summaryId . '"') && str_contains($home, 'action="/search"'));
$gradeId = (int) $db->value('SELECT grade_id FROM topics WHERE id = ?', [$topicId]);
$check('grade page lists its topics', str_contains($get("/grade/$gradeId")->body, 'href="/topic/' . $topicId . '"'));
$check('topic breadcrumb links to its grade', str_contains($get("/topic/$topicId")->body, 'href="/grade/' . $gradeId . '"'));
$check('unknown grade is not found', $get('/grade/999999')->status === 404);

// --- PowerPoint links, teacher guide, password change
$deckPost = static fn (string $link) => $post('/admin/deck', ['csrf' => $token(), 'link' => $link, 'title' => 'x', 'topic' => (string) $topicId, 'action' => 'publish']);
$decksBefore = (int) $db->value("SELECT COUNT(*) FROM items WHERE type = 'deck'");
$check('a PowerPoint file in Drive gets the "save as Google Slides" advice', str_contains($deckPost('https://drive.google.com/file/d/1AbCdEfGhIjKlMnOpQrStUvWxYz012345/view?usp=sharing')->body, 'שמירה כ-Google Slides'));
$check('a PowerPoint opened in Slides is not saved', str_contains($deckPost("$base/d/$id/edit?usp=sharing&ouid=1&rtpof=true&sd=true")->body, 'שמירה כ-Google Slides')
    && (int) $db->value("SELECT COUNT(*) FROM items WHERE type = 'deck'") === $decksBefore);
$guide = $get('/admin/guide');
$check('teacher guide opens and covers Gemini', $guide->status === 200 && str_contains($guide->body, 'העתקת הנחיה ל-Gemini') && str_contains($guide->body, 'ייבוא חכם'));
$check('password form opens', $get('/admin/password')->status === 200);
$other = new ArraySession();
$otherApp = new App($config, $db, $other);
$otherApp->handle(new Request('GET', '/admin/login', server: ['REMOTE_ADDR' => '10.0.0.2']));
$otherApp->handle(new Request('POST', '/admin/login', post: ['csrf' => (string) $other->get('csrf'), 'password' => $password], server: ['REMOTE_ADDR' => '10.0.0.2']));
$check('a second device is signed in', $otherApp->handle(new Request('GET', '/admin', server: ['REMOTE_ADDR' => '10.0.0.2']))->status === 200);
$newPassword = $password . '-new';
$check('password change without CSRF fails', $post('/admin/password', ['csrf' => 'bad', 'current' => $password, 'password' => $newPassword, 'confirm' => $newPassword])->status === 403);
$wrong = $post('/admin/password', ['csrf' => $token(), 'current' => 'wrong-password', 'password' => $newPassword, 'confirm' => $newPassword]);
$check('password change needs the current password', str_contains($wrong->body, 'הסיסמה הנוכחית שגויה') && password_verify($password, (string) $db->value("SELECT value FROM settings WHERE name = 'password_hash'")));
$check('new passwords must match', str_contains($post('/admin/password', ['csrf' => $token(), 'current' => $password, 'password' => $newPassword, 'confirm' => 'other-123456'])->body, 'אינן זהות'));
$check('new password must be long enough', str_contains($post('/admin/password', ['csrf' => $token(), 'current' => $password, 'password' => 'short', 'confirm' => 'short'])->body, 'לפחות 8'));
$post('/admin/password', ['csrf' => $token(), 'current' => $password, 'password' => $newPassword, 'confirm' => $newPassword]);
$newHash = (string) $db->value("SELECT value FROM settings WHERE name = 'password_hash'");
$check('password is changed and stored as a hash', password_verify($newPassword, $newHash) && !str_contains($newHash, $newPassword));
$check('this device stays signed in', $get('/admin')->status === 200);
$check('other devices are signed out', ($otherApp->handle(new Request('GET', '/admin', server: ['REMOTE_ADDR' => '10.0.0.2']))->headers['Location'] ?? '') === '/admin/login');
$password = $newPassword;

// --- Backup and restore (through the same routes the browser uses)
$json = static fn (\App\Http\Response $r): array => json_decode($r->body, true) ?: [];
$snapshot = static fn (): array => [
    $db->all('SELECT id, name, position, hidden, deleted_at FROM grades ORDER BY id'),
    $db->all('SELECT id, grade_id, name, position, hidden, deleted_at FROM topics ORDER BY id'),
    $db->all('SELECT id, topic_id, type, title, data, status, hidden, position, published_at, deleted_at FROM items ORDER BY id'),
    $db->all('SELECT id, sha256 FROM game_sources ORDER BY id'),
    $db->all('SELECT id, stored_name, sha256 FROM files ORDER BY id'),
];
$check('backup page opens', str_contains($get('/admin/backup')->body, 'הורדת גיבוי'));
$exported = $get('/admin/backup/content');
$content = $exported->body;
$backupData = json_decode($content, true);
$check('backup holds all content but no password or sessions', ($exported->headers['Cache-Control'] ?? '') === 'no-store' && $backupData['format'] === 'savion-backup'
    && count($backupData['items']) === (int) $db->value('SELECT COUNT(*) FROM items') && !str_contains($content, 'password') && !str_contains($content, '$2y$'));
$before = $snapshot();
$fileBytes = [];
foreach ($backupData['files'] as $f) {
    $fileBytes[$f['stored_name']] = $app->handle(new Request('GET', '/admin/backup/file', query: ['id' => (string) $f['id']], server: ['REMOTE_ADDR' => '10.0.0.1']))->body;
}
$check('backup can fetch every stored file, also of deleted items', count($fileBytes) === count($backupData['files']) && !in_array('', $fileBytes, true));
$stage = static function (string $content, array $files) use ($post, $token, $app, $json): string {
    $job = $json($post('/admin/restore/start', ['csrf' => $token()]))['job'];
    foreach (str_split($content, 100000) as $seq => $piece) {
        $post('/admin/restore/chunk', ['csrf' => $token(), 'job' => $job, 'seq' => (string) $seq, 'data' => $piece]);
    }
    foreach ($files as $name => $bytes) {
        $tmp = tempnam(sys_get_temp_dir(), 'rs');
        file_put_contents($tmp, $bytes);
        $app->handle(new Request('POST', '/admin/restore/file', post: ['csrf' => $token(), 'job' => $job, 'name' => $name], server: ['REMOTE_ADDR' => '10.0.0.1'],
            files: ['file' => ['name' => $name, 'tmp_name' => $tmp, 'error' => UPLOAD_ERR_OK, 'size' => strlen($bytes)]]));
    }
    return $job;
};
// Change things after the backup, then restore and compare.
$post('/admin/grade', ['csrf' => $token(), 'name' => 'כיתה שתימחק בשחזור']);
$db->run("UPDATE items SET title = 'שונה אחרי הגיבוי' WHERE id = ?", [$summaryId]);
$job = $stage($content, $fileBytes);
$preview = $json($post('/admin/restore/preview', ['csrf' => $token(), 'job' => $job]));
$check('preview compares the backup with the site', $preview['errors'] === [] && $preview['missing'] === [] && $preview['backup']['items'] < $preview['current']['items'] + 50
    && $preview['current']['grades'] === $preview['backup']['grades'] + 1);
$check('restore needs the typed word', str_contains($post('/admin/restore/apply', ['csrf' => $token(), 'job' => $job, 'confirm' => 'כן'])->body, 'שחזור') && $db->value("SELECT COUNT(*) FROM grades WHERE name = 'כיתה שתימחק בשחזור'") == 1);
$check('restore needs CSRF', $post('/admin/restore/apply', ['csrf' => 'bad', 'job' => $job, 'confirm' => 'שחזור'])->status === 403);
$db->run("UPDATE settings SET value = ? WHERE name = 'last_backup_at'", [(string) (time() - 4 * 3600)]);
$check('restore needs a fresh backup first', str_contains($post('/admin/restore/apply', ['csrf' => $token(), 'job' => $job, 'confirm' => 'שחזור'])->body, 'להוריד גיבוי'));
$get('/admin/backup/content');
$applied = $post('/admin/restore/apply', ['csrf' => $token(), 'job' => $job, 'confirm' => 'שחזור']);
$check('restore applies', ($json($applied)['ok'] ?? false) === true);
$check('restored content equals the backup', $snapshot() === $before);
$check('restore job is cleaned up', (int) $db->value('SELECT COUNT(*) FROM restore_rows') === 0 && !is_dir($uploadsDir . '/restore/' . $job));
$check('a used restore job cannot be applied again', $post('/admin/restore/apply', ['csrf' => $token(), 'job' => $job, 'confirm' => 'שחזור'])->status === 400);
$check('password survives a restore', password_verify($password, (string) $db->value("SELECT value FROM settings WHERE name = 'password_hash'")) && $get('/admin')->status === 200);

$hostile = $backupData;
$hostile['items'][] = ['id' => 999999, 'topic_id' => $topicId, 'type' => 'link', 'title' => 'x', 'description' => '', 'data' => ['url' => 'javascript:alert(1)'],
    'status' => 'published', 'hidden' => 0, 'position' => 1, 'created_at' => '2026-01-01 00:00:00', 'updated_at' => '2026-01-01 00:00:00', 'published_at' => null, 'deleted_at' => null];
$hostile['files'][] = ['id' => 999999, 'stored_name' => '../../index.php', 'original_name' => 'x', 'mime' => 'image/png', 'size' => 1, 'sha256' => str_repeat('0', 64), 'created_at' => '2026-01-01 00:00:00'];
$job = $stage(json_encode($hostile, JSON_UNESCAPED_UNICODE), $fileBytes);
$errors = $json($post('/admin/restore/preview', ['csrf' => $token(), 'job' => $job]))['errors'];
$check('hostile backup is refused with Hebrew reasons', count($errors) === 2 && str_contains($errors[0], 'פגום') && $post('/admin/restore/apply', ['csrf' => $token(), 'job' => $job, 'confirm' => 'שחזור'])->status === 400 && $snapshot() === $before);
$job = $stage('{"format":"savion-backup","version":1,"grades":[', []);
$check('damaged backup is refused', str_contains($json($post('/admin/restore/preview', ['csrf' => $token(), 'job' => $job]))['errors'][0] ?? '', 'פגום'));
$job = $stage($content, array_map(static fn (string $b): string => $b . 'x', $fileBytes));
$check('a changed file is caught by its checksum', $json($post('/admin/restore/preview', ['csrf' => $token(), 'job' => $job]))['missing'] !== [] || $fileBytes === []);
$check('a non-image file in the backup is refused', ($json($app->handle(new Request('POST', '/admin/restore/file', post: ['csrf' => $token(), 'job' => $job, 'name' => str_repeat('a', 32) . '.png'],
    server: ['REMOTE_ADDR' => '10.0.0.1'], files: ['file' => ['name' => 'x', 'tmp_name' => (static function () { $t = tempnam(sys_get_temp_dir(), 'rs'); file_put_contents($t, '<?php'); return $t; })(), 'error' => UPLOAD_ERR_OK, 'size' => 5]])))['error'] ?? '') !== '');
$post('/admin/restore/cancel', ['csrf' => $token(), 'job' => $job]);
$check('cancel removes the staged files', !is_dir($uploadsDir . '/restore/' . $job));
$check('backups keep topic colours and icons', str_contains($content, '"icon"') && isset($backupData['topics'][0]['color']));
$old = $backupData; foreach ($old['topics'] as &$t) { unset($t['icon'], $t['color']); } unset($t);
$check('an older backup without colours gets them guessed', \App\Backup\Backup::validate($old)[1]['topics'][0]['icon'] !== '');
$check('a newer backup version is refused', str_contains(\App\Backup\Backup::validate(['format' => 'savion-backup', 'version' => 99])[0][0], 'גרסה חדשה'));
[, $valid] = \App\Backup\Backup::validate($backupData);
$byId = static fn (array $items): array => array_column($items, null, 'id');
$check('backups keep summary images', ($byId($valid['items'])[$imgSummary]['data']['blocks'][1]['file_id'] ?? null) === $imageFile);
$tampered = $backupData;
foreach ($tampered['items'] as &$row) {
    if ((int) $row['id'] === $imgSummary) { $row['data']['blocks'][1]['file_id'] = 999999; }
}
unset($row);
[$tamperErrors, $tamperedValid] = \App\Backup\Backup::validate($tampered);
$check('a backup summary pointing at a missing image is refused', !isset($byId($tamperedValid['items'])[$imgSummary]) && $tamperErrors !== []);

// --- Editing, ordering, hiding, recycle bin, grades and topics
$deckId = (int) $db->value("SELECT MIN(id) FROM items WHERE type = 'deck' AND deleted_at IS NULL");
$deckRow = static fn (): array => $db->one('SELECT * FROM items WHERE id = ?', [$deckId]);
$bodyTopic = (int) $db->value("SELECT id FROM topics WHERE name = 'מערכות בגוף ומאזן מים'");
$version = (int) $deckRow()['version'];
$edit = ['csrf' => $token(), 'id' => (string) $deckId, 'title' => 'כותרת חדשה', 'topic' => (string) $bodyTopic,
    'link' => "$base/d/$id/view?usp=sharing", 'version' => (string) $version];
$check('edit form opens', $app->handle(new Request('GET', '/admin/item', query: ['id' => (string) $deckId], server: ['REMOTE_ADDR' => '10.0.0.1']))->status === 200);
$check('edit without CSRF fails', $post('/admin/item', ['csrf' => 'bad'] + $edit)->status === 403 && $deckRow()['title'] !== 'כותרת חדשה');
$post('/admin/item', $edit);
$check('edit saves title, topic and link', $deckRow()['title'] === 'כותרת חדשה' && (int) $deckRow()['topic_id'] === $bodyTopic
    && json_decode($deckRow()['data'], true)['slides_id'] === $id);
$check('edited deck shows on its new topic', str_contains($get("/topic/$bodyTopic")->body, 'כותרת חדשה'));
$stale = $post('/admin/item', ['title' => 'גרסה ישנה'] + $edit);
$check('saving over a newer version warns instead of overwriting', $stale->status === 200 && str_contains($stale->body, 'מישהו אחר שמר') && $deckRow()['title'] === 'כותרת חדשה');
$post('/admin/item', ['title' => 'גרסה ישנה', 'version' => (string) $deckRow()['version']] + $edit);
$check('teacher can save anyway after seeing the conflict', $deckRow()['title'] === 'גרסה ישנה');
$check('bad link in edit is refused', $post('/admin/item', ['link' => 'https://evil.example/x', 'version' => (string) $deckRow()['version']] + $edit)->status === 200
    && json_decode($deckRow()['data'], true)['slides_id'] === $id);

$post('/admin/item/hide', ['csrf' => $token(), 'id' => (string) $deckId]);
$check('hidden item is gone for students', !str_contains($get("/topic/$bodyTopic")->body, 'גרסה ישנה'));
$check('hidden item still listed for teachers', str_contains($get('/admin')->body, 'גרסה ישנה'));
$post('/admin/item/show', ['csrf' => $token(), 'id' => (string) $deckId]);
$check('shown item is back for students', str_contains($get("/topic/$bodyTopic")->body, 'גרסה ישנה'));

$post('/admin/item/duplicate', ['csrf' => $token(), 'id' => (string) $deckId]);
$copy = $db->one('SELECT * FROM items WHERE id = (SELECT MAX(id) FROM items)');
$check('duplicate is a draft copy in the same topic', $copy['title'] === 'גרסה ישנה (עותק)' && $copy['status'] === 'draft' && (int) $copy['topic_id'] === $bodyTopic);
$order = static fn (): array => array_map('intval', array_column($db->all(
    'SELECT id FROM items WHERE topic_id = ? AND deleted_at IS NULL ORDER BY position, id', [$bodyTopic]), 'id'));
$check('items start in the order added', $order() === [$deckId, (int) $copy['id']]);
$post('/admin/item/up', ['csrf' => $token(), 'id' => (string) $copy['id']]);
$check('moving up swaps with the neighbour', $order() === [(int) $copy['id'], $deckId]);
$post('/admin/item/up', ['csrf' => $token(), 'id' => (string) $copy['id']]);
$check('moving the first item up changes nothing', $order() === [(int) $copy['id'], $deckId]);
$post('/admin/item/down', ['csrf' => $token(), 'id' => (string) $copy['id']]);
$check('moving down swaps back', $order() === [$deckId, (int) $copy['id']]);

$post('/admin/item/delete', ['csrf' => $token(), 'id' => (string) $deckId]);
$check('removed item is in the recycle bin', str_contains($get('/admin/bin')->body, 'גרסה ישנה'));
$check('removed item cannot be edited', $app->handle(new Request('GET', '/admin/item', query: ['id' => (string) $deckId], server: ['REMOTE_ADDR' => '10.0.0.1']))->status === 404);
$post('/admin/item/restore', ['csrf' => $token(), 'id' => (string) $deckId]);
$check('restored item is back for students', $deckRow()['deleted_at'] === null && str_contains($get("/topic/$bodyTopic")->body, 'גרסה ישנה'));

$post('/admin/grade', ['csrf' => $token(), 'name' => 'כיתה ט']);
$newGrade = (int) $db->value("SELECT id FROM grades WHERE name = 'כיתה ט'");
$check('a grade can be added', $newGrade > 0);
$post('/admin/grade', ['csrf' => $token(), 'id' => (string) $newGrade, 'name' => 'כיתה ט׳']);
$check('a grade can be renamed', $db->value('SELECT name FROM grades WHERE id = ?', [$newGrade]) === 'כיתה ט׳');
$post('/admin/grade', ['csrf' => $token(), 'name' => '']);
$check('an empty grade name is refused', (int) $db->value('SELECT COUNT(*) FROM grades') === 3);
$post('/admin/topic/edit', ['csrf' => $token(), 'id' => (string) $bodyTopic, 'grade' => (string) $newGrade, 'name' => 'גוף האדם']);
$check('a topic can be renamed and moved to another grade', $db->one('SELECT name, grade_id FROM topics WHERE id = ?', [$bodyTopic]) === ['name' => 'גוף האדם', 'grade_id' => $newGrade]);
$check('renamed topic appears in navigation', str_contains($get('/')->body, 'גוף האדם') && str_contains($get('/')->body, 'כיתה ט׳'));
// Two teachers renaming the same grade or topic: the second save is held back, not silently lost.
$gradeVersion = (int) $db->value('SELECT version FROM grades WHERE id = ?', [$newGrade]);
$check('the grades page carries each version', str_contains($get('/admin/structure')->body, 'name="version" value="' . $gradeVersion . '"'));
$post('/admin/grade', ['csrf' => $token(), 'id' => (string) $newGrade, 'name' => 'כיתה ט (מורה א)', 'version' => (string) $gradeVersion]);
$clash = $post('/admin/grade', ['csrf' => $token(), 'id' => (string) $newGrade, 'name' => 'כיתה ט (מורה ב)', 'version' => (string) $gradeVersion]);
$check('a stale grade rename is held back and explained', $db->value('SELECT name FROM grades WHERE id = ?', [$newGrade]) === 'כיתה ט (מורה א)'
    && $clash->status === 200 && str_contains($clash->body, 'מורה אחר שינה את הכיתה') && str_contains($clash->body, 'כיתה ט (מורה ב)'));
$post('/admin/grade', ['csrf' => $token(), 'id' => (string) $newGrade, 'name' => 'כיתה ט׳', 'version' => (string) ($gradeVersion + 1)]);
$check('a rename over the current version is saved', $db->value('SELECT name FROM grades WHERE id = ?', [$newGrade]) === 'כיתה ט׳');
$topicVersion = (int) $db->value('SELECT version FROM topics WHERE id = ?', [$bodyTopic]);
$post('/admin/topic/edit', ['csrf' => $token(), 'id' => (string) $bodyTopic, 'grade' => (string) $newGrade, 'name' => 'גוף האדם א', 'version' => (string) $topicVersion]);
$clash = $post('/admin/topic/edit', ['csrf' => $token(), 'id' => (string) $bodyTopic, 'grade' => (string) $gradeId, 'name' => 'גוף האדם ב', 'color' => 'peach', 'version' => (string) $topicVersion]);
$check('a stale topic edit is held back: name, grade and colour unchanged', $db->one('SELECT name, grade_id FROM topics WHERE id = ?', [$bodyTopic]) === ['name' => 'גוף האדם א', 'grade_id' => $newGrade]
    && $db->value('SELECT color FROM topics WHERE id = ?', [$bodyTopic]) !== 'peach' && str_contains($clash->body, 'מורה אחר שינה את הנושא'));
$post('/admin/topic/edit', ['csrf' => $token(), 'id' => (string) $bodyTopic, 'grade' => (string) $newGrade, 'name' => 'גוף האדם', 'version' => (string) ($topicVersion + 1)]);
$check('a topic edit over the current version is saved', $db->value('SELECT name FROM topics WHERE id = ?', [$bodyTopic]) === 'גוף האדם');
$check('a rename with a hostile version is refused', $post('/admin/grade', ['csrf' => $token(), 'id' => (string) $newGrade, 'name' => 'x', 'version' => '0'])->status === 200
    && $db->value('SELECT name FROM grades WHERE id = ?', [$newGrade]) === 'כיתה ט׳');
$post('/admin/topic/hide', ['csrf' => $token(), 'id' => (string) $bodyTopic]);
$check('hidden topic is gone for students', !str_contains($get('/')->body, 'גוף האדם') && $get("/topic/$bodyTopic")->status === 404);
$post('/admin/topic/show', ['csrf' => $token(), 'id' => (string) $bodyTopic]);
$post('/admin/grade/delete', ['csrf' => $token(), 'id' => (string) $newGrade]);
$check('removing a grade hides its topics and items', !str_contains($get('/')->body, 'גוף האדם') && $get("/topic/$bodyTopic")->status === 404);
$check('admin list leaves out what is in the bin', !str_contains($get('/admin')->body, 'גוף האדם'));
$check('bin explains the parent is removed', str_contains($get('/admin/bin')->body, 'כיתה ט׳'));
$post('/admin/grade/restore', ['csrf' => $token(), 'id' => (string) $newGrade]);
$check('restoring the grade brings everything back', str_contains($get("/topic/$bodyTopic")->body, 'גרסה ישנה'));
$gradeOrder = static fn (): array => array_map('intval', array_column($db->all('SELECT id FROM grades WHERE deleted_at IS NULL ORDER BY position, id'), 'id'));
$post('/admin/grade/up', ['csrf' => $token(), 'id' => (string) $newGrade]);
$check('grades can be reordered', $gradeOrder()[1] === $newGrade);
$check('structure actions need CSRF', $post('/admin/grade/delete', ['csrf' => 'bad', 'id' => (string) $newGrade])->status === 403);
$check('unknown actions are not found', $post('/admin/grade/publish', ['csrf' => $token(), 'id' => (string) $newGrade])->status === 404);
// --- Topic of the week
$weeklyTopic = (int) $db->value("SELECT id FROM topics WHERE name = 'התא'");
$weeklyName = (string) $db->value('SELECT name FROM topics WHERE id = ?', [$weeklyTopic]);
$check('no topic of the week at first', !str_contains($get('/')->body, 'weekly-title'));
$signedOut = new App($config, $db, new ArraySession());
$signedOut->handle(new Request('POST', '/admin/topic/weekly', post: ['id' => (string) $weeklyTopic], server: ['REMOTE_ADDR' => '10.0.0.9']));
$check('signed-out visitors cannot set the topic of the week', !str_contains($get('/')->body, 'weekly-title'));
$check('setting the topic of the week needs CSRF', $post('/admin/topic/weekly', ['csrf' => 'bad', 'id' => (string) $weeklyTopic])->status === 403 && !str_contains($get('/')->body, 'weekly-title'));
$check('an unknown topic cannot be the topic of the week', $post('/admin/topic/weekly', ['csrf' => $token(), 'id' => '999999'])->status === 404);
$post('/admin/topic/weekly', ['csrf' => $token(), 'id' => (string) $weeklyTopic]);
$weeklyHome = $get('/')->body;
$check('home shows the topic of the week above the grades', str_contains($weeklyHome, 'id="weekly-title"') && strpos($weeklyHome, 'id="weekly-title"') < strpos($weeklyHome, 'class="grades"')
    && str_contains($weeklyHome, 'href="/topic/' . $weeklyTopic . '"'));
$check('the admin button says what it will do', str_contains($get('/admin/structure')->body, 'ביטול נושא השבוע') && str_contains($get('/admin/structure')->body, '>נושא השבוע<'));
$post('/admin/topic/hide', ['csrf' => $token(), 'id' => (string) $weeklyTopic]);
$check('a hidden topic of the week never reaches students', !str_contains($get('/')->body, 'weekly-title'));
$post('/admin/topic/show', ['csrf' => $token(), 'id' => (string) $weeklyTopic]);
$post('/admin/topic/delete', ['csrf' => $token(), 'id' => (string) $weeklyTopic]);
$check('a removed topic of the week never reaches students', !str_contains($get('/')->body, 'weekly-title'));
$post('/admin/topic/restore', ['csrf' => $token(), 'id' => (string) $weeklyTopic]);
$check('a restored topic of the week shows again', str_contains($get('/')->body, 'weekly-title'));
$post('/admin/topic/weekly', ['csrf' => $token(), 'id' => (string) $weeklyTopic]);
$check('choosing it again clears the topic of the week', !str_contains($get('/')->body, 'weekly-title'));
$check('admin pages have no stray English words', preg_match('/>[^<]*\b(?:Edit|Delete|Save|Cancel|Restore|Hide|Show|Move|Error)\b/', implode('', array_map(static fn (string $path): string => $get($path)->body, ['/admin', '/admin/structure', '/admin/bin', '/admin/guide', '/admin/password', '/admin/link', '/admin/summary', '/admin/game', '/admin/deck', '/admin/topic']))) === 0);
$visible = static fn (string $html): string => html_entity_decode(preg_replace('/\s+/', ' ', strip_tags((string) preg_replace('#<(script|style|textarea)\b.*?</\1>#s', '', $html))), ENT_QUOTES | ENT_HTML5, 'UTF-8');
$englishWords = [];
foreach (['/admin', '/admin/structure', '/admin/bin', '/admin/guide', '/admin/password', '/admin/link', '/admin/summary', '/admin/game', '/admin/deck', '/admin/topic', '/', "/topic/$topicId", '/search?q=x', '/nope'] as $path) {
    [$pathOnly, $q] = array_pad(explode('?q=', $path), 2, null);
    $html = $q === null ? $get($pathOnly)->body : $search($q);
    preg_match_all('/\b[A-Za-z]{3,}\b/', $visible($html), $found);
    foreach (array_diff($found[0], ['Google', 'Gemini', 'HTML', 'JPG', 'PNG', 'WEBP', 'GIF', 'PDF', 'MB', 'https', 'scouts', 'Slides', 'PowerPoint', 'Drive', 'PhET', 'html', 'game', /* the hostile topic name added above */ 'script']) as $word) {
        $englishWords[$path . ': ' . $word] = true;
    }
}
$check('no English words in visible text of admin and student pages' . ($englishWords === [] ? '' : ' (' . implode(', ', array_keys($englishWords)) . ')'), $englishWords === []);

// --- Sample game and summary
$samplesNow = static fn (): array => array_map('intval', array_column($db->all(
    "SELECT id FROM items WHERE title LIKE 'דוגמה:%' AND deleted_at IS NULL ORDER BY id"
), 'id'));
$check('samples need CSRF', $post('/admin/samples/add', ['csrf' => 'bad'])->status === 403 && $samplesNow() === []);
$post('/admin/samples/add', ['csrf' => $token()]);
$sampleIds = $samplesNow();
$check('one sample game and one sample summary are added', count($sampleIds) === 2
    && $db->all('SELECT type FROM items WHERE id IN (' . implode(',', $sampleIds) . ') ORDER BY id') === [['type' => 'game'], ['type' => 'summary']]);
$check('samples are drafts students cannot see', (int) $db->value("SELECT COUNT(*) FROM items WHERE id IN (" . implode(',', $sampleIds) . ") AND status = 'draft'") === 2
    && !str_contains($get('/')->body, 'דוגמה:'));
$check('the sample game passes the upload checks', \App\Games\GameCheck::analyze((string) $db->value(
    'SELECT html FROM game_sources ORDER BY id DESC LIMIT 1'))['errors'] === []);
$post('/admin/samples/add', ['csrf' => $token()]);
$check('samples are not added twice', count($samplesNow()) === 2);
$db->run("UPDATE items SET title = 'שם אחר' WHERE id = ?", [$sampleIds[1]]);
$check('admin shows the remove button while samples exist', str_contains($get('/admin')->body, '/admin/samples/remove'));
$post('/admin/samples/remove', ['csrf' => $token()]);
$check('one click moves every sample to the bin, even a renamed one',
    (int) $db->value('SELECT COUNT(*) FROM items WHERE id IN (' . implode(',', $sampleIds) . ') AND deleted_at IS NULL') === 0);
$check('samples can be added again after removal', str_contains($get('/admin')->body, '/admin/samples/add'));

$serverCheck = $get('/admin/check');
$check('server check page opens for teachers', $serverCheck->status === 200 && str_contains($serverCheck->body, 'גרסת PHP') && str_contains($serverCheck->body, 'InnoDB'));
$check('server check shows no config values', !str_contains($serverCheck->body, 'test-setup-key') && !str_contains($serverCheck->body, (string) $config->uploadsDir()));
// --- Design B2: topic colours and icons, featured game, no emoji
$cellTopic = $db->one("SELECT id, icon, color FROM topics WHERE name = 'התא'");
$check('migration gives existing topics a fitting icon and colour', $cellTopic !== null && $cellTopic['icon'] === 'cell' && $cellTopic['color'] === 'mint');
$check('every topic has a known icon and colour', (int) $db->value("SELECT COUNT(*) FROM topics WHERE icon NOT IN ('" . implode("','", array_keys(\App\Content\TopicStyle::ICONS)) . "') OR color NOT IN ('" . implode("','", array_keys(\App\Content\TopicStyle::COLORS)) . "')") === 0);
$gradeForStyle = (string) $db->value('SELECT MIN(id) FROM grades WHERE deleted_at IS NULL');
$post('/admin/topic', ['csrf' => $token(), 'grade' => $gradeForStyle, 'name' => 'כוכבים וחלל', 'icon' => 'auto', 'color' => 'auto']);
$check('a new topic gets a guess from its name', $db->one("SELECT icon FROM topics WHERE name = 'כוכבים וחלל'")['icon'] === 'planet');
$post('/admin/topic', ['csrf' => $token(), 'grade' => $gradeForStyle, 'name' => 'נושא בצבע שנבחר', 'icon' => 'magnet', 'color' => 'peach']);
$chosen = $db->one("SELECT id, icon, color FROM topics WHERE name = 'נושא בצבע שנבחר'");
$check('a chosen colour and icon are saved', $chosen['icon'] === 'magnet' && $chosen['color'] === 'peach');
$post('/admin/topic/edit', ['csrf' => $token(), 'id' => (string) $chosen['id'], 'grade' => $gradeForStyle, 'name' => 'נושא בצבע שנבחר']);
$check('renaming without the pickers keeps the colour and icon', $db->one('SELECT icon, color FROM topics WHERE id = ?', [$chosen['id']]) === ['icon' => 'magnet', 'color' => 'peach']);
$post('/admin/topic/edit', ['csrf' => $token(), 'id' => (string) $chosen['id'], 'grade' => $gradeForStyle, 'name' => 'נושא בצבע שנבחר', 'icon' => '"><script>', 'color' => 'red; x']);
$styled = $db->one('SELECT icon, color FROM topics WHERE id = ?', [$chosen['id']]);
$check('unknown icon and colour values fall back to safe defaults', $styled['icon'] === 'flask' && $styled['color'] === 'sky');
$check('topic style edit needs CSRF', $post('/admin/topic/edit', ['csrf' => 'bad', 'id' => (string) $chosen['id'], 'grade' => $gradeForStyle, 'name' => 'x', 'icon' => 'dna', 'color' => 'pink'])->status === 403
    && $db->value('SELECT icon FROM topics WHERE id = ?', [$chosen['id']]) === 'flask');
$check('topic sticker uses its colour class and icon', str_contains($get('/')->body, 'class="sticker c-mint" href="/topic/' . $cellTopic['id'] . '"'));
$publishedGame = $db->one("SELECT i.id, i.topic_id FROM items i JOIN topics t ON t.id = i.topic_id JOIN grades g ON g.id = t.grade_id
    WHERE i.type = 'game' AND i.status = 'published' AND i.hidden = 0 AND i.deleted_at IS NULL AND t.hidden = 0 AND t.deleted_at IS NULL AND g.hidden = 0 AND g.deleted_at IS NULL
    ORDER BY i.published_at DESC, i.id DESC LIMIT 1");
$homeBody = $get('/')->body;
$check('home shows the newest game as the "new" photo, or the logo when there is none', $publishedGame !== null
    ? str_contains($homeBody, 'class="photo') && str_contains($homeBody, '#game-' . $publishedGame['id'] . '"')
    : str_contains($homeBody, 'class="hero-logo"'));
$emoji = '/[\x{1F300}-\x{1FAFF}\x{2600}-\x{26FF}\x{2700}-\x{27BF}]/u';
$emojiPages = [];
foreach (['/', "/topic/$topicId", '/grade/' . $gradeForStyle, '/search?q=', '/admin', '/admin/structure', '/admin/bin', '/admin/topic', '/admin/summary', '/admin/game', '/admin/link'] as $path) {
    $body = str_starts_with($path, '/search') ? $search('') : $get($path)->body;
    if (preg_match($emoji, (string) preg_replace('#<(script|textarea)\b.*?</\1>#s', '', $body))) {
        $emojiPages[] = $path;
    }
}
$check('no emoji left in student or admin pages' . ($emojiPages === [] ? '' : ' (' . implode(', ', $emojiPages) . ')'), $emojiPages === []);
$check('every page credits its authors', str_contains($get('/')->body, 'נבנה על ידי עידו פלנר ואלון גנשפט') && str_contains($get('/admin')->body, 'עידו פלנר ואלון גנשפט')
    && str_contains((string) file_get_contents(dirname(__DIR__) . '/LICENSE'), 'All rights reserved'));
$check('icons are inline SVG, hidden from screen readers', str_contains($get('/')->body, '<svg class="ic"') && str_contains($get('/')->body, 'aria-hidden="true"'));

$session->data['auth']['seen'] = time() - 9 * 3600;
$check('idle session expires', ($get('/admin')->headers['Location'] ?? '') === '/admin/login');
$before = (int) $db->value('SELECT COUNT(*) FROM grades WHERE deleted_at IS NULL');
$post('/admin/grade/delete', ['csrf' => $token(), 'id' => (string) $newGrade]);
$post('/admin/item/hide', ['csrf' => $token(), 'id' => (string) $deckId]);
$check('signed-out teachers cannot change grades or items', (int) $db->value('SELECT COUNT(*) FROM grades WHERE deleted_at IS NULL') === $before
    && (int) $deckRow()['hidden'] === 0);
$check('signed-out teachers cannot open the bin', ($get('/admin/bin')->headers['Location'] ?? '') === '/admin/login');
$check('signed-out teachers cannot add samples', in_array($post('/admin/samples/add', ['csrf' => $token()])->status, [303, 403], true) && (int) $db->value("SELECT COUNT(*) FROM items WHERE title LIKE 'דוגמה:%' AND deleted_at IS NULL") === 0);
$check('signed-out visitors cannot open the server check', ($get('/admin/check')->headers['Location'] ?? '') === '/admin/login');
$jobsBefore = (int) $db->value('SELECT COUNT(*) FROM restore_jobs');
$check('signed-out visitors cannot download a backup', ($get('/admin/backup/content')->headers['Location'] ?? '') === '/admin/login'
    && in_array($post('/admin/restore/start', ['csrf' => $token()])->status, [303, 403], true)
    && (int) $db->value('SELECT COUNT(*) FROM restore_jobs') === $jobsBefore);

$get('/admin/login');
for ($i = 0; $i < 5; $i++) {
    $post('/admin/login', ['csrf' => $token(), 'password' => 'wrong'], '10.0.0.9');
}
$post('/admin/login', ['csrf' => $token(), 'password' => $password], '10.0.0.9');
$check('repeated failures lock that address briefly', $session->get('auth') === null);
$longest = (int) $db->value('SELECT MAX(locked_until) FROM login_attempts') - time();
$check('lock is at most five minutes', $longest > 0 && $longest <= 300);

// A browser that signed in before is counted on its own, so a shared school address cannot lock it out.
$login = static function (string $pw, string $ip, array $cookies = []) use ($app, $token) {
    return $app->handle(new Request('POST', '/admin/login', post: ['csrf' => $token(), 'password' => $pw], cookies: $cookies, server: ['REMOTE_ADDR' => $ip]));
};
$db->run('DELETE FROM login_attempts');
$first = $login($password, '10.0.0.20');
$issued = array_values(array_filter($first->cookies, static fn (array $c): bool => $c['name'] === 'savion-device'));
$check('signing in marks the browser as known', count($issued) === 1 && $issued[0]['options']['httponly'] === true
    && $issued[0]['options']['path'] === '/admin' && preg_match('/^[0-9a-f]{32}\.[0-9a-f]{64}$/', $issued[0]['value']) === 1);
$known = ['savion-device' => $issued[0]['value']];
$check('a known browser is not marked again', $login($password, '10.0.0.20', $known)->cookies === []);
$get('/admin/login');
for ($i = 0; $i < 8; $i++) {
    $login('wrong', '10.0.0.20');
}
$session->data = [];
$get('/admin/login');
$check('unknown browsers on that address are locked', ($login($password, '10.0.0.20')->headers['Location'] ?? '') !== '/admin' && $session->get('auth') === null);
$session->data = [];
$get('/admin/login');
$check('a known browser on the locked address still signs in', ($login($password, '10.0.0.20', $known)->headers['Location'] ?? '') === '/admin' && $session->get('auth') !== null);
$session->data = [];
$get('/admin/login');
$forged = ['savion-device' => substr($issued[0]['value'], 0, -1) . (str_ends_with($issued[0]['value'], '0') ? '1' : '0')];
$login($password, '10.0.0.20', $forged);
$check('a forged device token counts as unknown', $session->get('auth') === null);
$db->run('DELETE FROM login_attempts');
for ($i = 0; $i < \App\Auth\Auth::GLOBAL_FREE_ATTEMPTS; $i++) {
    $login('wrong', '10.2.' . intdiv($i, 4) . '.' . $i);
}
$session->data = [];
$get('/admin/login');
$login($password, '10.3.0.1');
$check('guessing from many addresses makes unknown browsers wait', $session->get('auth') === null);
$session->data = [];
$get('/admin/login');
$check('known browsers are not held by the global limit', ($login($password, '10.3.0.1', $known)->headers['Location'] ?? '') === '/admin');
$db->run('DELETE FROM login_attempts');

$httpsOnly = new App(new Config([]), $db, new ArraySession());
$check('admin refuses plain HTTP in production', $httpsOnly->handle(new Request('GET', '/admin'))->status === 403);

// --- Quick links bar
$check('quick links list topics for students', preg_match('#<nav class="quick".*href="/topic/' . $topicId . '"#s', $get('/')->body) === 1);
$check('no quick links on admin pages', !str_contains($get('/admin/login')->body, 'class="quick"'));

// --- Nothing the site needs may be left out of Git (and so out of a deploy)
$root = escapeshellarg(dirname(__DIR__));
$ignored = trim((string) shell_exec("git -C $root ls-files --others --ignored --exclude-standard -- public/app public/assets public/index.php public/.htaccess tests tools"));
$check('no source file is ignored by Git', $ignored === '');

// --- Private error log
$secretConfig = new Config(['db' => ['user' => 'dbuser', 'password' => 's3cret-pass']]);
$logged = ErrorLog::describe(new PDOException("Access denied for user 'dbuser'@'10.1.1.1' s3cret-pass"), $secretConfig);
$check('log hides config values', !str_contains($logged, 'dbuser') && !str_contains($logged, 's3cret') && str_contains($logged, 'Access denied'));
$check('log withholds parse messages', !str_contains(ErrorLog::describe(new ParseError('unexpected s3cret'), null), 's3cret'));

// Remove the temporary uploads folder and everything in it.
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($uploadsDir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
foreach (is_dir($uploadsDir) ? $it : [] as $entry) {
    $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
}
@rmdir($uploadsDir);

echo "\n$passed passed, $failed failed\n";
exit($failed === 0 ? 0 : 1);
