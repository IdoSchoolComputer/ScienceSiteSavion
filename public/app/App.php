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
                '/admin' => $this->adminPage('admin/start', ['title' => 'ניהול', 'items' => $this->content->adminItems(), 'flash' => $this->flash()]),
                '/admin/deck' => $this->deckForm($request),
                '/admin/topic' => $this->topicForm($request),
                '/admin/game' => $this->gameForm($request),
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
            case '/admin/item/publish':
                $this->content->publish((int) $request->input('id'));
                return Response::redirect('/admin');
            case '/admin/item/delete':
                $this->content->delete((int) $request->input('id'));
                return Response::redirect('/admin');
        }
        return $this->notFound();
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
            'grades' => $this->content->tree(),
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
            'grades' => $this->content->tree(),
            'gameTitle' => $title,
            'group' => $group,
            'topicId' => $topicId,
            'errors' => $errors,
        ]);
    }

    private function topicForm(Request $request): Response
    {
        $name = trim($request->input('name'));
        $gradeId = (int) $request->input('grade');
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
            'grades' => $this->content->tree(),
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
