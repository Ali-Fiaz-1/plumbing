<?php
// Dev server router: php -S 127.0.0.1:8100 -t public public/router.php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
if ($path === '/robots.txt') { require __DIR__ . '/robots.php'; return true; }
if ($path === '/sitemap.xml') { require __DIR__ . '/sitemap.php'; return true; }
$f = __DIR__ . $path;
if ($path !== '/' && is_file($f)) return false;
if (is_dir($f) && is_file(rtrim($f, '/') . '/index.php') && str_starts_with($path, '/admin')) { if (!str_ends_with($path, '/')) { header('Location: ' . $path . '/'); return true; } return false; }
require __DIR__ . '/page.php'; return true;
