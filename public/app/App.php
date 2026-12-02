<?php
declare(strict_types=1);

namespace App;

use App\Auth\Auth;
use App\Auth\Csrf;
use App\Auth\RateLimiter;
use App\Auth\Session;
use App\Content\Content;
use App\Db\Database;
use App\Games\GameCheck;
use App\Http\Request;
use App\Http\Response;
use App\Http\SecurityHeaders;
use App\Slides\SlidesLink;

/** Routing and request handling. Has no side effects on globals, so tests can call it directly. */
final class App
{
    private Auth $auth;
    private Csrf $csrf;
    private Content $content;

    public function __construct(private Config $config, Database $db, private Session $session)
    {
        $this->auth = new Auth(new Settings($db), $session, new RateLimiter($db), $config);
        $this->csrf = new Csrf($session);
        $this->content = new Content($db);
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
            return $this->page('home', ['title' => 'מדעים סביון', 'grades' => $this->content->tree(), 'isHome' => true]);
        }
        if (preg_match('#^/topic/(\d{1,9})$#', $request->path, $match)) {
            $topic = $this->content->visibleTopic((int) $match[1]);
            if ($topic !== null) {
                return $this->page('topic', [
                    'title' => $topic['name'],
                    'topic' => $topic,
                    'decks' => $this->content->visibleDecks((int) $match[1]),
                    'games' => $this->games((int) $match[1]),
                ]);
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
            return $this->message('הקובץ גדול מדי', 'השרת לא קיבל את הקובץ. נסו קובץ קטן יותר (עד 1MB).', 413);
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
                '/admin' => $this->adminPage('admin/start', ['title' => 'ניהול', 'tree' => $this->content->adminTree(), 'flash' => $this->flash()]),
                '/admin/deck' => $this->deckForm($request),
                '/admin/topic' => $this->topicForm($request),
                '/admin/game' => $this->gameForm($request),
                '/admin/item' => $this->itemForm($request),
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
            case '/admin/grade':
                return $this->gradeForm($request);
            case '/admin/topic/edit':
                return $this->topicEdit($request);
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
        $form = [
            'title' => $item['title'],
            'topic' => (int) $item['topic_id'],
            'link' => $item['type'] === 'deck' ? $item['deck']->openUrl() : '',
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
            if ($item['type'] === 'game') {
                if (!preg_match('/^[a-z0-9_-]{0,40}$/', $form['group'])) {
                    $errors[] = 'שם קבוצת ההתקדמות: אותיות אנגליות קטנות, ספרות, מקף או קו תחתון בלבד.';
                }
                $data = ['group' => $form['group']];
            }
            if ($errors === []) {
                $saved = $this->content->updateItem($id, $form['version'], [
                    'title' => $form['title'],
                    'topic_id' => $form['topic'],
                    'data' => $data,
                ]);
                if ($saved) {
                    $this->session->set('last_topic', $form['topic']);
                    $this->session->set('flash', ['השינויים נשמרו.']);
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
            'saved' => $conflict ? $this->content->adminItem($id) : null,
        ]);
    }

    private function structurePage(array $errors = []): Response
    {
        return $this->adminPage('admin/structure', [
            'title' => 'כיתות ונושאים',
            'tree' => $this->content->adminTree(),
            'errors' => $errors,
            'flash' => $this->flash(),
        ]);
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
            $this->content->renameGrade($id, $name);
            $this->session->set('flash', ['השם נשמר.']);
        }
        return Response::redirect('/admin/structure');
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
        $this->content->updateTopic($id, $gradeId, $name);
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
            $error = $this->auth->logIn($request->input('password'), $request->ip());
            if ($error === null) {
                $this->csrf->rotate();
                return Response::redirect('/admin');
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
                $errors[] = 'זה לא קישור למצגת של Google. פתחו את המצגת, העתיקו את הקישור והדביקו כאן.';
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

        return $this->adminPage('admin/game', [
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
                $this->session->set('last_topic', $this->content->addTopic($gradeId, $name));
                return Response::redirect('/admin');
            }
        }
        return $this->adminPage('admin/topic', [
            'title' => 'נושא חדש',
            'grades' => $this->content->adminGrades(),
            'name' => $name,
            'gradeId' => $gradeId,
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
