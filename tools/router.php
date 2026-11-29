<?php
// Router for PHP's built-in server (local development only). Mirrors public/.htaccess.
$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

if (preg_match('#^/(app|config|uploads)(/|$)|/\.#i', $path)) {
    http_response_code(403);
    return true;
}
$public = dirname(__DIR__) . '/public';
if ($path !== '/' && is_file($public . $path) && !str_ends_with(strtolower($path), '.php')) {
    return false; // static file
}
require $public . '/index.php';
return true;
