<?php
declare(strict_types=1);
$path = '/' . trim(rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'), '/');
if (PHP_SAPI === 'cli-server' && $path !== '/' && is_file(__DIR__ . $path) && !str_ends_with($path, '.php')) return false;
require dirname(__DIR__) . '/app/core.php';
require ROOT . '/app/mail.php';
require ROOT . '/app/api.php';
require ROOT . '/app/page.php';
header('X-Content-Type-Options: nosniff'); header('Referrer-Policy: strict-origin-when-cross-origin');
if (is_https()) header('Strict-Transport-Security: max-age=15552000');
session_name('siteadmin');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => is_https()]);
ini_set('session.use_strict_mode', '1'); ini_set('session.gc_maxlifetime', '43200');
if (!is_dir(STORE . '/sessions')) @mkdir(STORE . '/sessions', 0700, true);
session_save_path(STORE . '/sessions');
if (isset($_COOKIE['siteadmin']) || str_starts_with($path, '/api/') && $_SERVER['REQUEST_METHOD'] === 'POST') session_start();
if (preg_match('~^/api/([a-z_]+)$~', $path, $m)) { run_api($m[1]); exit; }
if ($path === '/sitemap.xml') { sitemap(); exit; }
if ($path === '/robots.txt') { header('Content-Type: text/plain'); echo "User-agent: *\nDisallow: /admin\nDisallow: /api/\nDisallow: /visit/\nSitemap: " . base_url() . "/sitemap.xml\n"; exit; }
if ($path === '/admin' || str_starts_with($path, '/admin/')) { admin_page(); exit; }
site_page($path);
