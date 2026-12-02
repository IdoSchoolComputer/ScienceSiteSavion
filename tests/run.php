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

// --- Migrations and seed
$check('four decks seeded', (int) $db->value("SELECT COUNT(*) FROM items WHERE type = 'deck'") === 4);
$migrator->migrate();
$check('migrating again changes nothing', (int) $db->value('SELECT COUNT(*) FROM items') === 4);

// --- Login and permissions
$config = new Config(['setup_key' => 'test-setup-key-0123456789', 'require_https' => false]);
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
$check('topic page embeds the player', str_contains($get("/topic/$topicId")->body, 'src="/game/' . $gameId . '"'));
$check('topic page still allows its own frames', str_contains($get("/topic/$topicId")->headers['Content-Security-Policy'] ?? '', "frame-src 'self' https://docs.google.com"));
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
$session->data['auth']['seen'] = time() - 9 * 3600;
$check('idle session expires', ($get('/admin')->headers['Location'] ?? '') === '/admin/login');

$get('/admin/login');
for ($i = 0; $i < 5; $i++) {
    $post('/admin/login', ['csrf' => $token(), 'password' => 'wrong'], '10.0.0.9');
}
$post('/admin/login', ['csrf' => $token(), 'password' => $password], '10.0.0.9');
$check('repeated failures lock that address briefly', $session->get('auth') === null);
$longest = (int) $db->value('SELECT MAX(locked_until) FROM login_attempts') - time();
$check('lock is at most five minutes', $longest > 0 && $longest <= 300);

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

echo "\n$passed passed, $failed failed\n";
exit($failed === 0 ? 0 : 1);
