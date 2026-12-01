<?php
declare(strict_types=1);

$uri = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$uri = rtrim($uri, '/');
if ($uri === '') {
    $uri = '/';
}

$publicDir = __DIR__;
$rootDir = dirname(__DIR__);

$pages = [
    '/' => [$publicDir . '/index.php', 'text/html; charset=utf-8'],
    '/admin' => [$rootDir . '/admin/index.php', 'text/html; charset=utf-8'],
    '/index.php' => [$publicDir . '/index.php', 'text/html; charset=utf-8'],
    '/styles.php' => [$publicDir . '/styles.php', 'text/css; charset=utf-8'],
    '/design/styles.php' => [$publicDir . '/styles.php', 'text/css; charset=utf-8'],
    '/design/admin.php' => [$rootDir . '/admin/admin.php', 'text/css; charset=utf-8'],
    '/admin/admin.php' => [$rootDir . '/admin/admin.php', 'text/css; charset=utf-8'],
];

if (isset($pages[$uri]) && is_file($pages[$uri][0])) {
    header('Content-Type: ' . $pages[$uri][1]);
    header('Cache-Control: public, max-age=0, must-revalidate');
    require $pages[$uri][0];
    return true;
}

$mime = [
    'css' => 'text/css; charset=utf-8',
    'js' => 'text/javascript; charset=utf-8',
    'json' => 'application/json; charset=utf-8',
    'svg' => 'image/svg+xml',
    'png' => 'image/png',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'gif' => 'image/gif',
    'webp' => 'image/webp',
    'ico' => 'image/x-icon',
    'woff' => 'font/woff',
    'woff2' => 'font/woff2',
    'webmanifest' => 'application/manifest+json',
];

$basename = basename($uri);
if (str_starts_with($uri, '/design/')) {
    $basename = substr($uri, strlen('/design/'));
}
$ext = strtolower(pathinfo($basename, PATHINFO_EXTENSION));

if ($ext !== '' && isset($mime[$ext])) {
    $directories = [$uri, '/admin' . $uri, '/' . $basename, '/admin/' . $basename];
    $bases = [$publicDir, $rootDir];

    foreach ($bases as $base) {
        foreach ($directories as $relative) {
            $candidate = realpath($base . '/' . ltrim($relative, '/'));
            if ($candidate === false || !is_file($candidate)) {
                continue;
            }
            header('Content-Type: ' . $mime[$ext]);
            header('Cache-Control: public, max-age=300');
            header('Content-Length: ' . (string) filesize($candidate));
            readfile($candidate);
            return true;
        }
    }
}

if (str_starts_with($uri, '/admin/api.php')) {
    require $rootDir . '/admin/api.php';
    return true;
}

if (str_starts_with($uri, '/api/admin')) {
    $_SERVER['TS_ADMIN_ROUTE'] = ltrim(substr($uri, strlen('/api/admin')), '/');
    require $rootDir . '/admin/api.php';
    return true;
}

if (str_starts_with($uri, '/api')) {
    require $publicDir . '/api.php';
    return true;
}

header('Content-Type: text/html; charset=utf-8');
require $publicDir . '/index.php';
return true;
