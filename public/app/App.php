<?php
declare(strict_types=1);

namespace App;

use App\Auth\Auth;
use App\Auth\Csrf;
use App\Auth\RateLimiter;
use App\Auth\Session;
use App\Content\Content;
use App\Db\Database;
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
                ]);
            }
        }
        return $this->notFound();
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
                '/admin' => $this->adminPage('admin/start', ['title' => 'ניהול', 'items' => $this->content->adminItems()]),
                '/admin/deck' => $this->deckForm($request),
                '/admin/topic' => $this->topicForm($request),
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
