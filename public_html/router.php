<?php
/**
 * Front router for PHP's built-in development server.
 *
 * Run it as:   php -S localhost:8000 -t public_html public_html/router.php
 *
 * The built-in server ignores .htaccess entirely, which is how v1 ended
 * up serving config.php, schema.sql and the live SQLite database to
 * anonymous visitors (tests ST-12 and DB-06). In v2 those files already
 * live outside this directory, so they are unreachable regardless. This
 * router adds a second layer: it refuses dot-files, any database or log
 * extension, and any attempt to traverse above the document root, and it
 * serves a proper 404 page instead of a bare white screen.
 */
$root = __DIR__;
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = rawurldecode($path);

// Directory traversal
if (strpos($path, '..') !== false) {
    http_response_code(400);
    exit('Bad request');
}

// Never serve dot-files except the .well-known directory
if (preg_match('#/\.(?!well-known/)#', $path)) {
    http_response_code(404);
    exit('Not found');
}

// Never serve data, source or log artefacts, whatever their location
if (preg_match('#\.(sqlite|sqlite3|db|sql|log|ini|env|bak|swp|dist)$#i', $path)) {
    http_response_code(404);
    exit('Not found');
}

$file = realpath($root . $path);

// Anything resolving outside the document root is refused
if ($file !== false && strpos($file, realpath($root)) !== 0) {
    http_response_code(403);
    exit('Forbidden');
}

if ($file !== false && is_file($file)) {
    return false;   // let the built-in server serve the static file
}

if ($path === '/' || $path === '') {
    require $root . '/index.php';
    return true;
}

http_response_code(404);
require $root . '/404.php';
return true;
