<?php
declare(strict_types=1);

namespace App;

use App\Auth\Auth;
use App\Backup\Backup;
use App\Auth\Csrf;
use App\Auth\RateLimiter;
use App\Auth\Session;
use App\Auth\TrustedDevice;
use App\Content\Content;
use App\Content\TopicStyle;
use App\Content\Samples;
use App\Db\Database;
use App\Files\FileStore;
use App\Games\GameCheck;
use App\Http\Request;
use App\Http\Response;
use App\Http\SecurityHeaders;
use App\Slides\SlidesLink;
use App\Summaries\GeminiPrompts;
use App\Summaries\SummaryParser;

/** Routing and request handling. Has no side effects on globals, so tests can call it directly. */
final class App
{
    private Auth $auth;
    private Csrf $csrf;
    private Content $content;
    private FileStore $files;
    private Backup $backup;
    private Settings $settings;
    private TrustedDevice $devices;
    private Diagnostics $diagnostics;
    private Samples $samples;

    public function __construct(private Config $config, Database $db, private Session $session)
    {
        $this->auth = new Auth(new Settings($db), $session, new RateLimiter($db), $config);
        $this->csrf = new Csrf($session);
        $this->content = new Content($db);
        $this->files = new FileStore($db, $config->uploadsDir());
        $this->backup = new Backup($db, $config->uploadsDir());
        $this->settings = new Settings($db);
        $this->devices = new TrustedDevice($this->settings);
        $this->diagnostics = new Diagnostics($db, $config);
        $this->samples = new Samples($db, $this->content, $this->settings);
    }

    public function handle(Request $request): Response
    {
        $isAdmin = $request->path === '/admin' || str_starts_with($request->path, '/admin/');
        $response = $isAdmin ? $this->admin($request) : $this->student($request);
        if ($isAdmin) {
            $response->headers['Cache-Control'] = 'no-store';
        }
        return SecurityHeaders::apply($response, $request, $this->config->hstsSeconds());
    }

    private function student(Request $request): Response
    {
        if ($request->method !== 'GET' && $request->method !== 'HEAD') {
            return $this->notFound();
        }
        if ($request->path === '/') {
            return $this->page('home', ['title' => 'מדעים סביון', 'grades' => $this->content->tree(), 'recent' => $this->content->recent(), 'featured' => $this->content->featuredGame(), 'weekly' => $this->weeklyTopic(), 'isHome' => true]);
        }
        if ($request->path === '/search') {
            $query = is_string($request->query['q'] ?? null) ? mb_substr(trim($request->query['q']), 0, 100) : '';
            return $this->page('search', ['title' => $query === '' ? 'חיפוש' : 'חיפוש: ' . $query, 'query' => $query, 'results' => $this->content->search($query)]);
        }
        if (preg_match('#^/grade/(\d{1,9})$#', $request->path, $match)) {
            $grade = $this->content->visibleGrade((int) $match[1]);
            if ($grade !== null) {
                return $this->page('grade', ['title' => $grade['name'], 'grade' => $grade]);
            }
        }
        if (preg_match('#^/topic/(\d{1,9})$#', $request->path, $match)) {
            $topic = $this->content->visibleTopic((int) $match[1]);
            if ($topic !== null) {
                return $this->page('topic', [
                    'title' => $topic['name'],
                    'topic' => $topic,
                    'decks' => $this->content->visibleDecks((int) $match[1]),
                    'summaries' => $this->content->visibleSummaries((int) $match[1]),
                    'resources' => $this->content->visibleResources((int) $match[1]),
                    'games' => $this->games((int) $match[1]),
                ]);
            }
        }
        if (preg_match('#^/file/(\d{1,9})$#', $request->path, $match)) {
            $teacher = $this->session->exists() && $this->auth->isSetUp() && $this->auth->check();
            $fileId = $this->content->fileOfItem((int) $match[1], $teacher);
            $file = $fileId === null ? null : $this->files->find($fileId);
            if ($file !== null) {
                return $this->sendFile($file, $teacher);
            }
        }
        if (preg_match('#^/summary/(\d{1,9})$#', $request->path, $match)) {
            $summary = $this->content->visibleSummary((int) $match[1]);
            if ($summary !== null) {
                return $this->page('summary', ['title' => $summary['title'], 'summary' => $summary]);
            }
        }
        // An image inside a summary: served only while that summary is visible to students.
        if (preg_match('#^/summary/(\d{1,9})/image/(\d{1,9})$#', $request->path, $match)) {
            $summary = $this->content->visibleSummary((int) $match[1]);
            $fileId = (int) $match[2];
            $used = $summary !== null && in_array($fileId, array_map(
                static fn (mixed $b): int => is_array($b) && ($b['type'] ?? '') === 'image' ? (int) ($b['file_id'] ?? 0) : 0,
                $summary['blocks']
            ), true);
            $file = $used ? $this->files->find($fileId) : null;
            if ($file !== null && str_starts_with($file['mime'], 'image/')) {
                return $this->sendFile($file, false);
            }
        }
        if (preg_match('#^/game/(\d{1,9})$#', $request->path, $match)) {
            // Only a signed-in teacher may open a draft (the admin preview). Students have no
            // session cookie, and looking for a login must not start a session for them.
            $teacher = $this->session->exists() && $this->auth->isSetUp() && $this->auth->check();
            $game = $this->content->game((int) $match[1], $teacher);
            if ($game !== null) {
                return $this->player($game, $teacher);
            }
        }
        return $this->notFound();
    }

    /** Games of a topic, each with the links to its sibling modules. @return list<array<string,mixed>> */
    private function games(int $topicId): array
    {
        $games = [];
        foreach ($this->content->visibleGames($topicId) as $row) {
            $full = $this->content->game((int) $row['id'], false);
            $row['modules'] = $full === null ? [] : $this->content->gameModules($full['group']);
            $games[] = $row;
        }
        return $games;
    }

    /**
     * The game page, shown inside the topic page and on its own. It carries its own strict policy:
     * the game runs in a sandboxed frame that can reach nothing outside it.
     * @param array<string,mixed> $game
     */
    private function player(array $game, bool $teacher): Response
    {
        $key = $game['group'] !== '' ? 'group:' . $game['group'] : 'game:' . $game['id'];
        $payload = json_encode(
            ['key' => $key, 'title' => $game['title'], 'html' => $game['html']],
            JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        $response = new Response(View::bare('game', ['title' => $game['title'], 'payload' => $payload]));
        $response->headers['Content-Security-Policy'] = "default-src 'none'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; "
            . "style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; media-src data: blob:; font-src 'self' data:; "
            . "connect-src 'none'; frame-src 'none'; base-uri 'none'; form-action 'none'; frame-ancestors 'self'";
        $response->headers['Content-Type'] = 'text/html; charset=UTF-8';
        if ($teacher) {
            $response->headers['Cache-Control'] = 'no-store';
        }
        return $response;
    }

    /** Every admin route passes through here: HTTPS, then CSRF, then login. */
    private function admin(Request $request): Response
    {
        if ($this->config->requireHttps() && !$request->isHttps()) {
            return $this->message('נדרש חיבור מאובטח', 'פתחו את האתר בכתובת שמתחילה ב-https.', 403);
        }
        if (!in_array($request->method, ['GET', 'HEAD', 'POST'], true)) {
            return $this->notFound();
        }
        if ($request->isPost() && $request->post === [] && (int) ($request->server['CONTENT_LENGTH'] ?? 0) > 0) {
            return $this->message('הקובץ גדול מדי', 'השרת לא קיבל את הקובץ. משחק: עד 1MB. תמונה או PDF: עד ' . FileStore::maxText() . '.', 413);
        }
        if ($request->isPost() && !$this->csrf->isValid($request->input(Csrf::FIELD))) {
            return $this->message('הטופס פג תוקף', 'חזרו לדף הקודם, רעננו אותו ונסו שוב.', 403);
        }

        if (!$this->auth->isSetUp()) {
            return $request->path === '/admin/setup' ? $this->setup($request) : Response::redirect('/admin/setup');
        }
        if ($request->path === '/admin/setup') {
            return $this->notFound();
        }
        if ($request->path === '/admin/login') {
            return $this->login($request);
        }
        if (!$this->auth->check()) {
            return Response::redirect('/admin/login');
        }

        if (!$request->isPost()) {
            return match ($request->path) {
                '/admin' => $this->adminPage('admin/start', ['title' => 'ניהול', 'tree' => $this->content->adminTree(), 'samples' => $this->samples->present(), 'flash' => $this->flash()]),
                '/admin/deck' => $this->deckForm($request),
                '/admin/topic' => $this->topicForm($request),
                '/admin/game' => $this->gameForm($request),
                '/admin/item' => $this->itemForm($request),
                '/admin/summary' => $this->summaryForm($request),
                '/admin/link' => $this->linkForm($request),
                '/admin/password' => $this->passwordForm($request),
                '/admin/guide' => $this->adminPage('admin/guide', ['title' => 'מדריך למורים']),
                '/admin/check' => $this->adminPage('admin/check', ['title' => 'בדיקת השרת', 'checks' => $this->diagnostics->checks($request)]),
                '/admin/backup' => $this->adminPage('admin/backup', ['title' => 'גיבוי ושחזור', 'counts' => $this->backup->counts(), 'lastBackup' => $this->settings->get('last_backup_at')]),
                '/admin/backup/content' => $this->backupContent(),
                '/admin/backup/file' => $this->backupFile((int) ($request->query['id'] ?? 0)),
                '/admin/summary/image' => $this->summaryImage((int) ($request->query['file'] ?? 0)),
                '/admin/structure' => $this->structurePage(),
                '/admin/bin' => $this->adminPage('admin/bin', ['title' => 'סל המחזור', 'bin' => $this->content->recycleBin(), 'flash' => $this->flash()]),
                default => $this->notFound(),
            };
        }
        switch ($request->path) {
            case '/admin/logout':
                $this->auth->logOut();
                return Response::redirect('/admin/login');
            case '/admin/deck':
                return $this->deckForm($request);
            case '/admin/topic':
                return $this->topicForm($request);
            case '/admin/game':
                return $this->gameForm($request);
            case '/admin/item':
                return $this->itemForm($request);
            case '/admin/summary':
                return $this->summaryForm($request);
            case '/admin/link':
                return $this->linkForm($request);
            case '/admin/password':
                return $this->passwordForm($request);
            case '/admin/grade':
                return $this->gradeForm($request);
            case '/admin/topic/edit':
                return $this->topicEdit($request);
            case '/admin/topic/weekly':
                return $this->setWeeklyTopic((int) $request->input('id'));
            case '/admin/samples/add':
                $topicId = (int) $this->session->get('last_topic');
                if (!$this->content->topicExists($topicId)) {
                    $topicId = (int) ($this->content->tree()[0]['topics'][0]['id'] ?? 0);
                }
                $added = $this->samples->add($topicId);
                $this->session->set('flash', [$added
                    ? 'נוספו משחק וסיכום לדוגמה, כטיוטות. התלמידים לא רואים אותם עד שמפרסמים.'
                    : 'לא נוספו דוגמאות: כבר יש דוגמאות באתר, או שאין עדיין נושא.']);
                return Response::redirect('/admin#samples');
            case '/admin/samples/remove':
                $count = $this->samples->remove();
                $this->session->set('flash', [$count > 0 ? 'הדוגמאות הועברו לסל המחזור.' : 'אין דוגמאות למחיקה.']);
                return Response::redirect('/admin#samples');
        }
        if (preg_match('#^/admin/restore/(start|chunk|file|preview|apply|cancel)$#', $request->path, $match)) {
            return $this->restore($match[1], $request);
        }
        if (preg_match('#^/admin/(item|topic|grade)/(publish|hide|show|duplicate|up|down|delete|restore)$#', $request->path, $match)) {
            return $this->quickAction($match[1], $match[2], (int) $request->input('id'));
        }
        return $this->notFound();
    }

    /** Small one-click actions from the lists. Each says what happened, and where to undo it. */
    private function quickAction(string $kind, string $action, int $id): Response
    {
        $table = ['item' => 'items', 'topic' => 'topics', 'grade' => 'grades'][$kind];
        $back = match (true) {
            $action === 'restore' => '/admin/bin',
            $kind === 'item' => '/admin#item-' . $id,
            default => '/admin/structure',
        };
        $message = null;
        switch ($action) {
            case 'publish':
                if ($kind !== 'item') {
                    return $this->notFound();
                }
                $this->content->publish($id);
                $message = 'הפריט פורסם.';
                break;
            case 'hide':
            case 'show':
                $this->content->setHidden($table, $id, $action === 'hide');
                $message = $action === 'hide' ? 'הוסתר מהתלמידים. אפשר להציג שוב בכל רגע.' : 'מוצג שוב לתלמידים.';
                break;
            case 'duplicate':
                if ($kind !== 'item') {
                    return $this->notFound();
                }
                $copy = $this->content->duplicate($id);
                if ($copy !== null) {
                    $back = '/admin/item?id=' . $copy;
                    $message = 'נוצר עותק כטיוטה. אפשר לערוך אותו כאן.';
                }
                break;
            case 'up':
            case 'down':
                $this->content->move($table, $id, $action === 'up' ? -1 : 1);
                break;
            case 'delete':
                $this->content->remove($table, $id);
                $message = 'הועבר לסל המחזור. אפשר לשחזר משם.';
                if ($kind === 'item') {
                    $back = '/admin';
                }
                break;
            case 'restore':
                $this->content->restore($table, $id);
                $message = 'שוחזר.';
                break;
        }
        if ($message !== null) {
            $this->session->set('flash', [$message]);
        }
        return Response::redirect($back);
    }

    /** Edits an item's title, topic and (for a deck) link, warning if another teacher saved in between. */
    private function itemForm(Request $request): Response
    {
        $id = (int) ($request->isPost() ? $request->input('id') : ($request->query['id'] ?? 0));
        $item = $this->content->adminItem($id);
        if ($item === null) {
            return $this->message('הפריט לא נמצא', 'ייתכן שמורה אחר העביר אותו לסל המחזור.', 404);
        }
        if ($item['type'] === 'summary') {
            return Response::redirect('/admin/summary?id=' . $id);
        }
        $form = [
            'title' => $item['title'],
            'topic' => (int) $item['topic_id'],
            'link' => match ($item['type']) {
                'deck' => $item['deck']->openUrl(),
                'link' => (string) ($item['data']['url'] ?? ''),
                default => '',
            },
            'group' => (string) ($item['data']['group'] ?? ''),
            'version' => (int) $item['version'],
        ];
        $errors = [];
        $conflict = false;

        if ($request->isPost()) {
            $form = [
                'title' => trim($request->input('title')),
                'topic' => (int) $request->input('topic'),
                'link' => trim($request->input('link')),
                'group' => trim($request->input('group')),
                'version' => (int) $request->input('version'),
            ];
            $data = [];
            if ($form['title'] === '' || mb_strlen($form['title']) > 200) {
                $errors[] = 'כתבו כותרת של עד 200 תווים.';
            }
            if (!$this->content->topicExists($form['topic'])) {
                $errors[] = 'בחרו נושא.';
            }
            if ($item['type'] === 'deck') {
                $deck = SlidesLink::parse($form['link']);
                if ($deck === null) {
                    $errors[] = 'זה לא קישור למצגת של Google. פתחו את המצגת, העתיקו את הקישור והדביקו כאן.';
                } else {
                    $data = ['slides_id' => $deck->id, 'published' => $deck->published];
                }
            }
            if ($item['type'] === 'link') {
                $url = self::httpsLink($form['link']);
                if ($url === null) {
                    $errors[] = 'כתבו קישור מלא שמתחיל ב-https://';
                } else {
                    $data = ['url' => $url];
                }
            }
            $newHtml = null;
            if ($item['type'] === 'game') {
                if (!preg_match('/^[a-z0-9_-]{0,40}$/', $form['group'])) {
                    $errors[] = 'שם קבוצת ההתקדמות: אותיות אנגליות קטנות, ספרות, מקף או קו תחתון בלבד.';
                }
                $data = ['group' => $form['group']];
                // An optional new file replaces the game in place: same place, title and progress group.
                $file = $request->file('file');
                if ($file !== null) {
                    if (($file['error'] ?? 0) !== UPLOAD_ERR_OK || (int) ($file['size'] ?? 0) > GameCheck::MAX_BYTES) {
                        $errors[] = 'הקובץ לא עלה, או שהוא גדול מ-1MB.';
                    } else {
                        $newHtml = (string) file_get_contents((string) $file['tmp_name']);
                        $errors = array_merge($errors, GameCheck::analyze($newHtml)['errors']);
                    }
                }
            }
            if ($errors === []) {
                $saved = $this->content->updateItem($id, $form['version'], [
                    'title' => $form['title'],
                    'topic_id' => $form['topic'],
                    'data' => $data,
                    'game_html' => $newHtml,
                ]);
                if ($saved) {
                    $this->session->set('last_topic', $form['topic']);
                    $this->session->set('flash', $newHtml === null ? ['השינויים נשמרו.'] : array_merge(
                        [$item['status'] === 'published' && !$item['hidden']
                            ? 'קובץ המשחק הוחלף, והתלמידים כבר רואים את הגרסה החדשה. פתחו "תצוגה מקדימה" וודאו שהיא עובדת.'
                            : 'קובץ המשחק הוחלף. פתחו "תצוגה מקדימה", ודאו שהוא עובד, ואז לחצו "פרסום".'],
                        GameCheck::analyze($newHtml)['warnings']
                    ));
                    return Response::redirect('/admin#item-' . $id);
                }
                // Another teacher saved first: show both versions and let this teacher decide.
                $conflict = true;
            }
        }

        return $this->adminPage('admin/item', [
            'title' => 'עריכה',
            'item' => $item,
            'form' => $form,
            'grades' => $this->content->adminTree(),
            'errors' => $errors,
            'conflict' => $conflict,
            'fileLost' => $conflict && ($newHtml ?? null) !== null,
            'saved' => $conflict ? $this->content->adminItem($id) : null,
        ]);
    }

    /**
     * Summaries: a start screen (Gemini prompt + "ייבוא חכם"), then one card editor for imported, new and
     * existing summaries. Every change is a plain form post, so nothing is saved until "שמירה" or "פרסום".
     */
    private function summaryForm(Request $request): Response
    {
        $existing = null;
        $id = (int) ($request->isPost() ? $request->input('id') : ($request->query['id'] ?? 0));
        if ($id > 0) {
            $existing = $this->content->adminItem($id);
            if ($existing === null || $existing['type'] !== 'summary') {
                return $this->message('הסיכום לא נמצא', 'ייתכן שמורה אחר העביר אותו לסל המחזור.', 404);
            }
        }

        if (!$request->isPost()) {
            if ($existing !== null) {
                return $this->summaryEditor([
                    'id' => $id,
                    'version' => (int) $existing['version'],
                    'status' => $existing['status'],
                    'title' => $existing['title'],
                    'abstract' => (string) ($existing['data']['abstract'] ?? ''),
                    'blocks' => SummaryParser::cleanBlocks(is_array($existing['data']['blocks'] ?? null) ? $existing['data']['blocks'] : []),
                    'topic' => (int) $existing['topic_id'],
                    'unrecognized' => '',
                ]);
            }
            if (($request->query['new'] ?? '') === '1') {
                return $this->summaryEditor(self::emptySummary((int) $this->session->get('last_topic')));
            }
            $topicId = (int) ($request->query['topic'] ?? $this->session->get('last_topic'));
            $length = (string) ($request->query['length'] ?? 'medium');
            $level = (string) ($request->query['level'] ?? 'regular');
            $promptTopic = $this->promptTopic($topicId);
            return $this->adminPage('admin/summary-start', [
                'title' => 'הוספת סיכום',
                'grades' => $this->content->adminTree(),
                'topicId' => $promptTopic['id'],
                'length' => isset(GeminiPrompts::LENGTHS[$length]) ? $length : 'medium',
                'level' => isset(GeminiPrompts::LEVELS[$level]) ? $level : 'regular',
                'prompt' => GeminiPrompts::summary($promptTopic['grade'], $promptTopic['topic'], $length, $level),
                'errors' => [],
            ]);
        }

        $op = $request->input('op');
        if ($op === 'import') {
            $pasted = $request->input('text');
            if (trim($pasted) === '' || strlen($pasted) > 200000) {
                return $this->adminPage('admin/summary-start', [
                    'title' => 'הוספת סיכום',
                    'grades' => $this->content->adminTree(),
                    'topicId' => (int) $request->input('topic'),
                    'length' => 'medium',
                    'level' => 'regular',
                    'prompt' => '',
                    'errors' => [trim($pasted) === '' ? 'הדביקו את התשובה של Gemini בתיבה.' : 'הטקסט ארוך מדי.'],
                ]);
            }
            $parsed = SummaryParser::parse($pasted);
            $state = self::emptySummary((int) $request->input('topic'));
            $state['title'] = $parsed['title'];
            $state['abstract'] = $parsed['abstract'];
            $state['blocks'] = $parsed['blocks'];
            $state['unrecognized'] = implode("\n", $parsed['unrecognized']);
            return $this->summaryEditor($state, [], $parsed['outside'], true);
        }

        $state = [
            'id' => $id,
            'version' => (int) $request->input('version'),
            'status' => $existing['status'] ?? 'draft',
            'title' => trim($request->input('title')),
            'abstract' => trim($request->input('abstract')),
            'blocks' => SummaryParser::cleanBlocks($request->records('blocks', ['type', 'text', 'definition', 'file_id'], SummaryParser::MAX_BLOCKS + 1)),
            'topic' => (int) $request->input('topic'),
            'unrecognized' => trim($request->input('unrecognized')),
        ];
        // An image block may only point at a stored image; anything else shows as "file missing".
        $images = $this->content->imageFileIds(array_column($state['blocks'], 'file_id'));
        foreach ($state['blocks'] as &$block) {
            if ($block['type'] === 'image' && !in_array($block['file_id'], $images, true)) {
                $block['file_id'] = 0;
            }
        }
        unset($block);

        // A chosen image is added as a new block whichever button was pressed, so it is never silently dropped.
        $upload = $request->file('file');
        if ($upload !== null || $op === 'add:image') {
            $error = null;
            if ($upload === null) {
                $error = 'בחרו תמונה ואז לחצו "+ תמונה".';
            } elseif (count($state['blocks']) >= SummaryParser::MAX_BLOCKS) {
                $error = 'אפשר עד ' . SummaryParser::MAX_BLOCKS . ' פריטים בסיכום.';
            } elseif (!in_array(FileStore::sniff((string) @file_get_contents((string) $upload['tmp_name'], false, null, 0, 16)), ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
                $error = 'בסיכום אפשר להוסיף רק תמונה (JPG, PNG, WEBP, GIF).';
            } else {
                $stored = $this->files->store($upload);
                if (isset($stored['error'])) {
                    $error = $stored['error'];
                } else {
                    $state['blocks'][] = ['type' => 'image', 'text' => '', 'definition' => '', 'file_id' => $stored['id']];
                    return $this->summaryEditor($state, [], [], false, false, 'התמונה נוספה בסוף הסיכום. כתבו לה תיאור קצר.');
                }
            }
            return $this->summaryEditor($state, [$error]);
        }

        // Card operations: add, remove, move. They only change the form.
        if (preg_match('/^(add):(heading|paragraph|bullet|term)$|^(remove|up|down):(\d{1,3})$/', $op, $match)) {
            $blocks = $state['blocks'];
            if ($match[1] === 'add' && count($blocks) < SummaryParser::MAX_BLOCKS) {
                $blocks[] = ['type' => $match[2], 'text' => '', 'definition' => ''];
            } elseif (($match[3] ?? '') !== '') {
                $index = (int) $match[4];
                $target = $match[3] === 'up' ? $index - 1 : $index + 1;
                if ($match[3] === 'remove' && isset($blocks[$index])) {
                    array_splice($blocks, $index, 1);
                } elseif (isset($blocks[$index], $blocks[$target])) {
                    [$blocks[$index], $blocks[$target]] = [$blocks[$target], $blocks[$index]];
                }
            }
            $state['blocks'] = array_values($blocks);
            return $this->summaryEditor($state);
        }

        if ($op !== 'draft' && $op !== 'publish' && $op !== 'force-draft' && $op !== 'force-publish') {
            return $this->summaryEditor($state, [], [], true);
        }
        $unrecognized = $state['unrecognized'] === '' ? [] : explode("\n", $state['unrecognized']);
        $errors = array_column(SummaryParser::problems($state['title'], $state['blocks'], $unrecognized), 'text');
        if (!$this->content->topicExists($state['topic'])) {
            $errors[] = 'בחרו נושא.';
        }
        if (count($state['blocks']) > SummaryParser::MAX_BLOCKS) {
            $errors[] = 'אפשר עד ' . SummaryParser::MAX_BLOCKS . ' פריטים בסיכום.';
        }
        if ($errors !== []) {
            return $this->summaryEditor($state, $errors, [], true);
        }

        $publish = $op === 'publish' || $op === 'force-publish';
        $data = ['abstract' => $state['abstract'], 'blocks' => $state['blocks']];
        if ($id === 0) {
            $id = $this->content->addSummary($state['topic'], $state['title'], $data, $publish);
        } else {
            if (str_starts_with($op, 'force-')) {
                $state['version'] = (int) $this->content->adminItem($id)['version'];
            }
            if (!$this->content->updateItem($id, $state['version'], ['title' => $state['title'], 'topic_id' => $state['topic'], 'data' => $data])) {
                return $this->summaryEditor($state, [], [], true, true);
            }
            if ($publish) {
                $this->content->publish($id);
            }
        }
        $this->session->set('last_topic', $state['topic']);
        $this->session->set('flash', [$publish ? 'הסיכום פורסם.' : 'הסיכום נשמר כטיוטה. התלמידים עוד לא רואים אותו.']);
        return Response::redirect('/admin#item-' . $id);
    }

    /**
     * @param array<string,mixed> $state
     * @param list<string> $errors
     * @param list<string> $outside
     */
    private function summaryEditor(array $state, array $errors = [], array $outside = [], bool $checked = false, bool $conflict = false, string $notice = ''): Response
    {
        $unrecognized = $state['unrecognized'] === '' ? [] : explode("\n", (string) $state['unrecognized']);
        $problems = $checked ? SummaryParser::problems($state['title'], $state['blocks'], $unrecognized) : [];
        return $this->adminPage('admin/summary', [
            'title' => $state['id'] ? 'עריכת סיכום' : 'סיכום חדש',
            'state' => $state,
            'grades' => $this->content->adminTree(),
            'errors' => $errors,
            'problems' => $problems,
            'outside' => $outside,
            'conflict' => $conflict,
            'notice' => $notice,
            'correction' => array_filter($problems, static fn (array $p): bool => !($p['local'] ?? false)) === []
                ? '' : SummaryParser::correctionRequest($problems, $unrecognized),
        ]);
    }

    /** @return array<string,mixed> */
    private static function emptySummary(int $topicId): array
    {
        return ['id' => 0, 'version' => 0, 'status' => 'draft', 'title' => '', 'abstract' => '', 'blocks' => [], 'topic' => $topicId, 'unrecognized' => ''];
    }

    /** The topic (and its grade) a prompt is filled with; falls back to the first topic. @return array{id:int,grade:string,topic:string} */
    private function promptTopic(int $topicId): array
    {
        $first = null;
        foreach ($this->content->adminTree() as $grade) {
            foreach ($grade['topics'] as $topic) {
                $entry = ['id' => (int) $topic['id'], 'grade' => (string) $grade['name'], 'topic' => (string) $topic['name']];
                $first ??= $entry;
                if ((int) $topic['id'] === $topicId) {
                    return $entry;
                }
            }
        }
        return $first ?? ['id' => 0, 'grade' => '', 'topic' => ''];
    }

    /** "קישור או קובץ": a title, a topic, and either an https link or one image or PDF. */
    private function linkForm(Request $request): Response
    {
        $title = trim($request->input('title'));
        $url = trim($request->input('url'));
        $topicId = (int) ($request->isPost() ? $request->input('topic') : $this->session->get('last_topic'));
        $errors = [];
        if ($request->isPost()) {
            $upload = $request->file('file');
            if ($title === '' || mb_strlen($title) > 200) {
                $errors[] = 'כתבו כותרת של עד 200 תווים.';
            }
            if (!$this->content->topicExists($topicId)) {
                $errors[] = 'בחרו נושא.';
            }
            if ($upload === null && $url === '') {
                $errors[] = 'הדביקו קישור או בחרו קובץ.';
            } elseif ($upload !== null && $url !== '') {
                $errors[] = 'בחרו קישור או קובץ, לא את שניהם. כדי להוסיף את שניהם, הוסיפו אותם בנפרד.';
            } elseif ($url !== '' && self::httpsLink($url) === null) {
                $errors[] = 'כתבו קישור מלא שמתחיל ב-https://';
            } elseif ($url !== '' && SlidesLink::parse($url) !== null) {
                $errors[] = 'זה קישור למצגת של Google. הוסיפו אותו מ"מצגת", ואז התלמידים יראו את המצגת בתוך האתר.';
            }
            $action = $request->input('action');
            if ($errors === [] && ($action === 'publish' || $action === 'draft')) {
                if ($upload !== null) {
                    $stored = $this->files->store($upload);
                    if (isset($stored['error'])) {
                        $errors[] = $stored['error'];
                    } else {
                        $id = $this->content->addResource($topicId, 'file', $title, ['file_id' => $stored['id']], $action === 'publish');
                    }
                } else {
                    $id = $this->content->addResource($topicId, 'link', $title, ['url' => self::httpsLink($url)], $action === 'publish');
                }
                if (isset($id)) {
                    $this->session->set('last_topic', $topicId);
                    $this->session->set('flash', [$action === 'publish' ? 'נוסף לאתר.' : 'נשמר כטיוטה. התלמידים עוד לא רואים אותו.']);
                    return Response::redirect('/admin#item-' . $id);
                }
            }
        }
        return $this->adminPage('admin/link', [
            'title' => 'קישור או קובץ',
            'grades' => $this->content->adminTree(),
            'linkTitle' => $title,
            'url' => $url,
            'topicId' => $topicId,
            'errors' => $errors,
            'maxText' => FileStore::maxText(),
        ]);
    }

    /** A PowerPoint file in Drive, or one opened in the Slides editor without converting it ("rtpof=true"). */
    private static function looksLikeOfficeFile(string $link): bool
    {
        $link = strtolower($link);
        return str_contains($link, 'rtpof=true')
            || (str_contains($link, 'drive.google.com/') && (str_contains($link, '/file/d/') || str_contains($link, 'open?id=')))
            || preg_match('/\.pptx?(\?|$|#)/', $link) === 1;
    }

    /** An https address without a user name or password, or null. */
    private static function httpsLink(string $url): ?string
    {
        $url = trim((string) preg_replace('/[\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{FEFF}]/u', '', $url));
        $parts = parse_url($url);
        if (
            strlen($url) > 2000 || !is_array($parts) || strtolower($parts['scheme'] ?? '') !== 'https'
            || ($parts['host'] ?? '') === '' || isset($parts['user']) || isset($parts['pass']) || preg_match('/\s/', $url)
        ) {
            return null;
        }
        return $url;
    }

    /** @param array{path:string,mime:string,name:string,size:int} $file */
    /** An image for the summary editor's preview, before the summary is saved or published. Teachers only. */
    private function summaryImage(int $fileId): Response
    {
        $file = in_array($fileId, $this->content->imageFileIds([$fileId]), true) ? $this->files->find($fileId) : null;
        return $file === null ? $this->notFound() : $this->sendFile($file, true);
    }

    private function sendFile(array $file, bool $teacher): Response
    {
        $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', 'application/pdf' => 'pdf'][$file['mime']];
        $response = new Response((string) file_get_contents($file['path']), 200, [
            'Content-Type' => $file['mime'],
            'Content-Disposition' => "inline; filename=\"file.$extension\"; filename*=UTF-8''" . rawurlencode($file['name']),
            'Cache-Control' => $teacher ? 'no-store' : 'public, max-age=3600',
        ]);
        // Images get a policy that runs nothing; a PDF keeps the default policy so the browser's viewer works.
        if ($file['mime'] !== 'application/pdf') {
            $response->headers['Content-Security-Policy'] = "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox";
        }
        return $response;
    }

    private function passwordForm(Request $request): Response
    {
        $error = null;
        if ($request->isPost()) {
            $error = $this->auth->changePassword(
                $request->input('current'),
                $request->input('password'),
                $request->input('confirm'),
                $request->ip()
            );
            if ($error === null) {
                $this->csrf->rotate();
                $this->session->set('flash', ['הסיסמה הוחלפה. כל מי שהיה מחובר במכשיר אחר צריך להיכנס מחדש עם הסיסמה החדשה.']);
                return Response::redirect('/admin');
            }
        }
        return $this->adminPage('admin/password', ['title' => 'החלפת סיסמה', 'error' => $error]);
    }

    /** All content as JSON, for the browser to put into the backup ZIP. */
    private function backupContent(): Response
    {
        $this->settings->set('last_backup_at', (string) time());
        return self::json($this->backup->export());
    }

    /** One stored file for the backup (any file, also those of drafts and the recycle bin). */
    private function backupFile(int $id): Response
    {
        $file = $this->files->find($id);
        if ($file === null) {
            return $this->notFound();
        }
        return new Response((string) file_get_contents($file['path']), 200, ['Content-Type' => 'application/octet-stream']);
    }

    /** The restore steps, called by assets/js/backup.js. Every answer is JSON with a Hebrew "error" when something is wrong. */
    private function restore(string $step, Request $request): Response
    {
        $job = $request->input('job');
        switch ($step) {
            case 'start':
                return self::json(['job' => $this->backup->startJob(), 'chunk' => Backup::MAX_CHUNK_BYTES]);
            case 'chunk':
                $error = $this->backup->addChunk($job, (int) $request->input('seq'), $request->input('data'));
                return self::json($error === null ? ['ok' => true] : ['error' => $error], $error === null ? 200 : 400);
            case 'file':
                $upload = $request->file('file');
                $error = $upload === null ? 'קובץ מהגיבוי לא התקבל.' : $this->backup->addFile($job, $request->input('name'), $upload);
                return self::json($error === null ? ['ok' => true] : ['error' => $error], $error === null ? 200 : 400);
            case 'preview':
                $preview = $this->backup->preview($job);
                return self::json([
                    'errors' => $preview['errors'],
                    'missing' => $preview['missing'],
                    'backup' => $preview['counts'],
                    'current' => $this->backup->counts(),
                ]);
            case 'apply':
                if (trim($request->input('confirm')) !== 'שחזור') {
                    return self::json(['error' => 'כדי לשחזר, כתבו בתיבה את המילה: שחזור'], 400);
                }
                $last = (int) $this->settings->get('last_backup_at');
                if (time() - $last > 3 * 3600) {
                    return self::json(['error' => 'לפני שחזור צריך להוריד גיבוי של מה שיש באתר עכשיו (כפתור "הורדת גיבוי"), ואז לנסות שוב.'], 400);
                }
                $error = $this->backup->apply($job);
                if ($error === null) {
                    $this->session->set('flash', ['השחזור הושלם. בדקו שהכול נראה כמו שציפיתם.']);
                }
                return self::json($error === null ? ['ok' => true] : ['error' => $error], $error === null ? 200 : 400);
            case 'cancel':
                $this->backup->discard($job);
                return self::json(['ok' => true]);
        }
        return $this->notFound();
    }

    /** @param array<mixed> $data */
    private static function json(array $data, int $status = 200): Response
    {
        return new Response(
            json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE),
            $status,
            ['Content-Type' => 'application/json; charset=UTF-8']
        );
    }

    private function structurePage(array $errors = []): Response
    {
        return $this->adminPage('admin/structure', [
            'title' => 'כיתות ונושאים',
            'tree' => $this->content->adminTree(),
            'weeklyId' => (int) $this->settings->get('weekly_topic'),
            'errors' => $errors,
            'flash' => $this->flash(),
        ]);
    }

    /** The topic chosen as "נושא השבוע", only while students can see it (hidden or removed ones vanish). @return array<string,mixed>|null */
    private function weeklyTopic(): ?array
    {
        $id = (int) $this->settings->get('weekly_topic');
        if ($id <= 0) {
            return null;
        }
        foreach ($this->content->tree() as $grade) {
            foreach ($grade['topics'] as $topic) {
                if ((int) $topic['id'] === $id) {
                    return $topic + ['grade_name' => $grade['name']];
                }
            }
        }
        return null;
    }

    /** Marks one topic as the topic of the week (id 0, or the current one again, clears it). */
    private function setWeeklyTopic(int $id): Response
    {
        $current = (int) $this->settings->get('weekly_topic');
        if ($id > 0 && !$this->content->topicExists($id)) {
            return $this->notFound();
        }
        $clear = $id <= 0 || $id === $current;
        $this->settings->set('weekly_topic', $clear ? '0' : (string) $id);
        $this->session->set('flash', [$clear ? 'נושא השבוע בוטל.' : 'הנושא נבחר כנושא השבוע. הוא מופיע בראש דף הבית.']);
        return Response::redirect('/admin/structure');
    }

    /** Adds a grade (no id) or renames one. */
    private function gradeForm(Request $request): Response
    {
        $name = trim($request->input('name'));
        $id = (int) $request->input('id');
        if ($name === '' || mb_strlen($name) > 100) {
            return $this->structurePage(['כתבו שם כיתה של עד 100 תווים.']);
        }
        if ($id === 0) {
            $this->content->addGrade($name);
            $this->session->set('flash', ['הכיתה נוספה. עכשיו אפשר להוסיף לה נושאים.']);
        } elseif ($this->content->gradeExists($id)) {
            if (!$this->content->renameGrade($id, $name, self::expectedVersion($request))) {
                return $this->structurePage([self::renameConflict('הכיתה', (string) $this->content->gradeName($id), $name)]);
            }
            $this->session->set('flash', ['השם נשמר.']);
        }
        return Response::redirect('/admin/structure');
    }

    /** The version a structure form was drawn from, or null when the form sent none. */
    private static function expectedVersion(Request $request): ?int
    {
        $version = $request->input('version');
        return ctype_digit($version) ? (int) $version : null;
    }

    /** Everyone shares one login, so two teachers can rename the same grade or topic at once. */
    private static function renameConflict(string $kind, string $saved, string $mine): string
    {
        return "מורה אחר שינה את $kind בזמן שעבדתם, והשינוי שלכם (\"$mine\") עוד לא נשמר. מה ששמור עכשיו: \"$saved\". "
            . 'הדף מציג עכשיו את הגרסה השמורה. כדי לשמור את השינוי שלכם בכל זאת, כתבו אותו שוב ולחצו על כפתור השמירה.';
    }

    /** Renames a topic or moves it to another grade. */
    private function topicEdit(Request $request): Response
    {
        $name = trim($request->input('name'));
        $id = (int) $request->input('id');
        $gradeId = (int) $request->input('grade');
        if ($name === '' || mb_strlen($name) > 150) {
            return $this->structurePage(['כתבו שם נושא של עד 150 תווים.']);
        }
        if (!$this->content->topicExists($id) || !$this->content->gradeExists($gradeId)) {
            return $this->structurePage(['הנושא או הכיתה לא נמצאו. ייתכן שמורה אחר שינה אותם; רעננו את הדף.']);
        }
        if (!$this->content->updateTopic($id, $gradeId, $name, self::expectedVersion($request))) {
            return $this->structurePage([self::renameConflict('הנושא', (string) $this->content->topicName($id), $name)]);
        }
        // A form without the pickers (or with nothing chosen) keeps the topic's current colour and icon.
        if ($request->input('icon') !== '' || $request->input('color') !== '') {
            $current = $this->content->topicStyle($id);
            $this->content->setTopicStyle(
                $id,
                $request->input('icon') !== '' ? $request->input('icon') : $current['icon'],
                $request->input('color') !== '' ? $request->input('color') : $current['color']
            );
        }
        $this->session->set('flash', ['הנושא נשמר.']);
        return Response::redirect('/admin/structure');
    }

    private function setup(Request $request): Response
    {
        $error = null;
        if ($request->isPost()) {
            $error = $this->auth->setUp(
                $request->input('setup_key'),
                $request->input('password'),
                $request->input('confirm'),
                $request->ip()
            );
            if ($error === null) {
                return Response::redirect('/admin/login');
            }
        }
        return $this->adminPage('admin/setup', ['title' => 'הגדרה ראשונה', 'error' => $error]);
    }

    private function login(Request $request): Response
    {
        $error = null;
        if ($request->isPost()) {
            $secure = $this->config->requireHttps() || $request->isHttps();
            $device = $this->devices->verify($request->cookie(TrustedDevice::cookieName($secure)));
            $error = $this->auth->logIn($request->input('password'), $request->ip(), $device);
            if ($error === null) {
                $this->csrf->rotate();
                $response = Response::redirect('/admin');
                if ($device === null) {
                    $response->withCookie(TrustedDevice::cookieName($secure), $this->devices->issue(), TrustedDevice::cookieOptions($secure));
                }
                return $response;
            }
        }
        return $this->adminPage('admin/login', ['title' => 'כניסת מורים', 'error' => $error]);
    }

    /** First submit shows exactly what students will see; the second one saves. */
    private function deckForm(Request $request): Response
    {
        $link = trim($request->input('link'));
        $title = trim($request->input('title'));
        $topicId = (int) ($request->isPost() ? $request->input('topic') : $this->session->get('last_topic'));
        $errors = [];
        $deck = null;

        if ($request->isPost()) {
            $deck = SlidesLink::parse($link);
            if ($deck === null) {
                $errors[] = self::looksLikeOfficeFile($link)
                    ? 'זה קישור לקובץ PowerPoint ב-Drive, ואותו אי אפשר להציג באתר. פתחו אותו, בחרו "קובץ" ← "שמירה כ-Google Slides", והדביקו את הקישור של המצגת החדשה.'
                    : 'זה לא קישור למצגת של Google. פתחו את המצגת, העתיקו את הקישור והדביקו כאן.';
            } elseif (self::looksLikeOfficeFile($link)) {
                $errors[] = 'זו מצגת PowerPoint שנפתחה ב-Google, ולרוב התלמידים לא יוכלו לראות אותה באתר. בחרו בה "קובץ" ← "שמירה כ-Google Slides", והדביקו את הקישור של המצגת החדשה.';
                $deck = null;
            }
            if ($title === '' || mb_strlen($title) > 200) {
                $errors[] = 'כתבו כותרת של עד 200 תווים.';
            }
            if (!$this->content->topicExists($topicId)) {
                $errors[] = 'בחרו נושא.';
            }
            $action = $request->input('action');
            if ($errors === [] && ($action === 'publish' || $action === 'draft')) {
                $this->content->addDeck($topicId, $title, $deck, $action === 'publish');
                $this->session->set('last_topic', $topicId);
                return Response::redirect('/admin');
            }
        }

        return $this->adminPage('admin/deck', [
            'title' => 'הוספת מצגת',
            'grades' => $this->content->adminTree(),
            'link' => $link,
            'deckTitle' => $title,
            'topicId' => $topicId,
            'errors' => $errors,
            'preview' => $errors === [] ? $deck : null,
        ]);
    }

    /** A one-time message that survives one redirect. @return list<string> */
    private function flash(): array
    {
        $messages = $this->session->get('flash');
        $this->session->set('flash', null);
        return is_array($messages) ? array_values(array_filter($messages, 'is_string')) : [];
    }

    /** Uploads an HTML game. It is saved as a draft: preview it, then publish. */
    private function gameForm(Request $request): Response
    {
        $title = trim($request->input('title'));
        $group = trim($request->input('group'));
        $topicId = (int) ($request->isPost() ? $request->input('topic') : $this->session->get('last_topic'));
        $errors = [];

        if ($request->isPost()) {
            $file = $request->file('file');
            $html = '';
            if ($file === null) {
                $errors[] = 'בחרו קובץ HTML של משחק.';
            } elseif (($file['error'] ?? 0) !== UPLOAD_ERR_OK || (int) ($file['size'] ?? 0) > GameCheck::MAX_BYTES) {
                $errors[] = 'הקובץ לא עלה, או שהוא גדול מ-1MB.';
            } else {
                $html = (string) file_get_contents((string) $file['tmp_name']);
                $errors = GameCheck::analyze($html)['errors'];
            }
            if ($title === '' || mb_strlen($title) > 200) {
                $errors[] = 'כתבו כותרת של עד 200 תווים.';
            }
            if (!preg_match('/^[a-z0-9_-]{0,40}$/', $group)) {
                $errors[] = 'שם קבוצת ההתקדמות: אותיות אנגליות קטנות, ספרות, מקף או קו תחתון בלבד.';
            }
            if (!$this->content->topicExists($topicId)) {
                $errors[] = 'בחרו נושא.';
            }
            if ($errors === []) {
                $this->content->addGame($topicId, $title, $html, $group, false);
                $this->session->set('last_topic', $topicId);
                $this->session->set('flash', array_merge(
                    ['המשחק נשמר כטיוטה. פתחו "תצוגה מקדימה", ודאו שהוא עובד, ואז לחצו "פרסום".'],
                    GameCheck::analyze($html)['warnings']
                ));
                return Response::redirect('/admin');
            }
        }

        $promptTopic = $this->promptTopic((int) ($request->query['prompt_topic'] ?? $topicId));
        return $this->adminPage('admin/game', [
            'prompt' => GeminiPrompts::game($promptTopic['grade'], $promptTopic['topic']),
            'promptTopicId' => $promptTopic['id'],
            'title' => 'הוספת משחק',
            'grades' => $this->content->adminTree(),
            'gameTitle' => $title,
            'group' => $group,
            'topicId' => $topicId,
            'errors' => $errors,
        ]);
    }

    private function topicForm(Request $request): Response
    {
        $name = trim($request->input('name'));
        $gradeId = (int) ($request->isPost()
            ? $request->input('grade')
            : $this->content->gradeOfTopic((int) $this->session->get('last_topic')));
        $errors = [];
        if ($request->isPost()) {
            if ($name === '' || mb_strlen($name) > 150) {
                $errors[] = 'כתבו שם נושא של עד 150 תווים.';
            }
            if (!$this->content->gradeExists($gradeId)) {
                $errors[] = 'בחרו כיתה.';
            }
            if ($errors === []) {
                $topicId = $this->content->addTopic($gradeId, $name);
                // "auto" (or nothing) means: guess a colour and icon from the name; the teacher can change them later.
                [$guessIcon, $guessColor] = TopicStyle::guess($name, $topicId);
                $icon = $request->input('icon');
                $color = $request->input('color');
                $this->content->setTopicStyle(
                    $topicId,
                    isset(TopicStyle::ICONS[$icon]) ? $icon : $guessIcon,
                    isset(TopicStyle::COLORS[$color]) ? $color : $guessColor
                );
                $this->session->set('last_topic', $topicId);
                return Response::redirect('/admin');
            }
        }
        return $this->adminPage('admin/topic', [
            'title' => 'נושא חדש',
            'grades' => $this->content->adminGrades(),
            'name' => $name,
            'gradeId' => $gradeId,
            'icon' => $request->input('icon') ?: 'auto',
            'color' => $request->input('color') ?: 'auto',
            'errors' => $errors,
        ]);
    }

    /** @param array<string,mixed> $data */
    private function page(string $template, array $data, int $status = 200): Response
    {
        $data += ['isAdmin' => false];
        // The quick-links bar is for students; it follows the topics teachers add.
        $data['nav'] = $data['isAdmin'] ? [] : $this->content->tree();
        return new Response(View::render($template, $data), $status);
    }

    /** @param array<string,mixed> $data */
    private function adminPage(string $template, array $data): Response
    {
        return $this->page($template, $data + ['isAdmin' => true, 'csrf' => $this->csrf->field()]);
    }

    private function message(string $title, string $text, int $status): Response
    {
        return $this->page('message', ['title' => $title, 'text' => $text], $status);
    }

    private function notFound(): Response
    {
        return $this->message('הדף לא נמצא', 'ייתכן שהקישור ישן או שהדף הוסר.', 404);
    }
}
