<?php
declare(strict_types=1);

use App\App;
use App\Auth\PhpSession;
use App\Config;
use App\Db\Database;
use App\Db\Migrator;
use App\Http\Request;
use App\Http\Response;
use App\Http\SecurityHeaders;
use App\View;

ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

require __DIR__ . '/app/bootstrap.php';

$request = Request::fromGlobals();

$unavailable = static function (string $title, string $text, int $status) use ($request): void {
    $body = View::render('message', ['title' => $title, 'text' => $text, 'isAdmin' => false]);
    SecurityHeaders::apply(new Response($body, $status), $request, 0)->send();
};

try {
    $config = Config::load();
    if ($config === null) {
        $unavailable('האתר עדיין לא הוגדר', 'חסר קובץ ההגדרות.', 503);
        return;
    }
    $database = Database::connect($config->database());
    if (!(new Migrator($database, __DIR__ . '/app/migrations'))->migrate()) {
        $unavailable('האתר מתעדכן', 'נסו שוב בעוד דקה.', 503);
        return;
    }
    $secure = $config->requireHttps() || $request->isHttps();
    (new App($config, $database, new PhpSession($database, $secure)))->handle($request)->send();
} catch (Throwable $error) {
    // The log never contains the exception arguments, which could include the password.
    error_log(sprintf('%s: %s in %s:%d', $error::class, $error->getMessage(), $error->getFile(), $error->getLine()));
    $unavailable('משהו השתבש', 'נסו שוב בעוד כמה דקות.', 500);
}
