<?php
// Router for PHP's built-in server (local development only). Mirrors public/.htaccess.
$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

$public = dirname(__DIR__) . '/public';
if (preg_match('#^/(app|config|uploads)(/|$)|/\.#i', $path)) {
    // Like Apache: blocked, then shown the Hebrew "not found" page through ErrorDocument.
    require $public . '/index.php';
    return true;
}
if ($path !== '/' && is_file($public . $path) && !str_ends_with(strtolower($path), '.php')) {
    return false; // static file
}
require $public . '/index.php';
return true;
