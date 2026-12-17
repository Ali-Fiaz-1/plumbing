<?php
// Core: session, database, schema, settings, auth helpers, activity log.
$__https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
if (session_status() === PHP_SESSION_NONE) {
    session_name('plsess');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $__https, 'httponly' => true, 'samesite' => 'Strict']);
    session_start();
}
date_default_timezone_set('America/Chicago');
const DATA_DIR = __DIR__ . '/../data';
const UPLOAD_DIR = __DIR__ . '/../public/uploads';
const IDLE_SECONDS = 3600;

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $pdo = new PDO('sqlite:' . DATA_DIR . '/site.db');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA journal_mode=WAL; PRAGMA foreign_keys=ON; PRAGMA busy_timeout=5000');
    migrate($pdo);
    return $pdo;
}

function migrate(PDO $p): void {
    $p->exec("CREATE TABLE IF NOT EXISTS content(k TEXT PRIMARY KEY, v TEXT)");
    $ver = (int)($p->query("SELECT v FROM content WHERE k='_schema'")->fetchColumn() ?: 0);
    if ($ver >= 2) return;
    $p->exec("
    CREATE TABLE IF NOT EXISTS leads(id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, phone TEXT, email TEXT, city TEXT, tasks TEXT, message TEXT, source TEXT, origin TEXT DEFAULT '', status TEXT DEFAULT 'new', value REAL DEFAULT 0, notes TEXT DEFAULT '', created_at TEXT, updated_at TEXT);
    CREATE TABLE IF NOT EXISTS users(id INTEGER PRIMARY KEY, username TEXT UNIQUE, hash TEXT);
    CREATE TABLE IF NOT EXISTS login_attempts(id INTEGER PRIMARY KEY AUTOINCREMENT, ip TEXT, username TEXT, ok INTEGER, at INTEGER);
    CREATE INDEX IF NOT EXISTS la_ip ON login_attempts(ip, at);
    CREATE TABLE IF NOT EXISTS activity(id INTEGER PRIMARY KEY AUTOINCREMENT, at TEXT, user TEXT, ip TEXT, action TEXT, detail TEXT);
    CREATE TABLE IF NOT EXISTS pages(
      id INTEGER PRIMARY KEY AUTOINCREMENT, type TEXT NOT NULL DEFAULT 'page', template TEXT NOT NULL DEFAULT 'content',
      system INTEGER DEFAULT 0, slug TEXT, parent_id INTEGER, path TEXT UNIQUE, title TEXT, h1 TEXT,
      status TEXT DEFAULT 'draft', publish_at TEXT, trashed_at TEXT, placeholder INTEGER DEFAULT 0, sort INTEGER DEFAULT 0, listed INTEGER DEFAULT 1,
      seo_title TEXT, seo_desc TEXT, canonical TEXT, robots_index INTEGER DEFAULT 1, robots_follow INTEGER DEFAULT 1, in_sitemap INTEGER DEFAULT 1,
      focus_kw TEXT, og_title TEXT, og_desc TEXT, og_image TEXT, tw_title TEXT, tw_desc TEXT, tw_image TEXT,
      custom_jsonld TEXT, head_code TEXT, redirect_to TEXT, summary TEXT, image TEXT, sections TEXT DEFAULT '[]', locale TEXT DEFAULT 'en-US',
      created_at TEXT, updated_at TEXT, published_at TEXT);
    CREATE TABLE IF NOT EXISTS revisions(id INTEGER PRIMARY KEY AUTOINCREMENT, page_id INTEGER, kind TEXT, data TEXT, at TEXT, user TEXT);
    CREATE INDEX IF NOT EXISTS rev_page ON revisions(page_id, at);
    CREATE TABLE IF NOT EXISTS media(id INTEGER PRIMARY KEY AUTOINCREMENT, path TEXT UNIQUE, orig_name TEXT, alt TEXT DEFAULT '', decorative INTEGER DEFAULT 0, w INTEGER, h INTEGER, bytes INTEGER, mime TEXT, created_at TEXT);
    CREATE TABLE IF NOT EXISTS faqs(id INTEGER PRIMARY KEY AUTOINCREMENT, q TEXT, a TEXT, sort INTEGER DEFAULT 0, owner_page_id INTEGER, visible INTEGER DEFAULT 1);
    CREATE TABLE IF NOT EXISTS faq_pages(faq_id INTEGER, page_id INTEGER, PRIMARY KEY(faq_id, page_id));
    CREATE TABLE IF NOT EXISTS menus(id INTEGER PRIMARY KEY AUTOINCREMENT, location TEXT, label TEXT, page_id INTEGER, url TEXT, sort INTEGER DEFAULT 0, col TEXT DEFAULT '');
    CREATE TABLE IF NOT EXISTS projects(id INTEGER PRIMARY KEY AUTOINCREMENT, title TEXT, image TEXT, service_id INTEGER, area TEXT, sort INTEGER DEFAULT 0, visible INTEGER DEFAULT 1, col INTEGER DEFAULT 0);
    CREATE TABLE IF NOT EXISTS blocks(k TEXT PRIMARY KEY, label TEXT, data TEXT);
    CREATE TABLE IF NOT EXISTS redirects(id INTEGER PRIMARY KEY AUTOINCREMENT, from_path TEXT UNIQUE, to_path TEXT, code INTEGER DEFAULT 301, hits INTEGER DEFAULT 0, auto INTEGER DEFAULT 0, source_page INTEGER, created_at TEXT);
    CREATE TABLE IF NOT EXISTS notfound(path TEXT PRIMARY KEY, hits INTEGER DEFAULT 1, last_at TEXT, referrer TEXT);
    CREATE TABLE IF NOT EXISTS dismissed(k TEXT PRIMARY KEY, at TEXT);
    CREATE TABLE IF NOT EXISTS checklist(k TEXT PRIMARY KEY, done INTEGER DEFAULT 0);
    ");
    // add lead columns for CRM extras
    foreach (["ALTER TABLE leads ADD COLUMN mail_status TEXT DEFAULT ''"] as $q) { try { $p->exec($q); } catch (Throwable $e) {} }
    $p->exec("INSERT OR REPLACE INTO content(k,v) VALUES('_schema','2')");
    require_once __DIR__ . '/seed.php';
    seed_all($p);
}

function defaults(): array {
    return [
        'brand' => 'Bright Tide Plumbing', 'phone' => '(713) 555-0142', 'phone_raw' => '+17135550142', 'whatsapp' => '',
        'email' => 'hello@example.com', 'notify_email' => '', 'hours' => 'Opening hours to be confirmed', 'hours_schema' => '',
        'street' => '', 'city' => 'Houston', 'state' => 'TX', 'postal' => '',
        'facebook' => '', 'instagram' => '', 'google_profile' => '', 'logo' => '', 'favicon' => '',
        'site_url' => '', 'title_suffix' => '', 'default_desc' => 'Plumber in {city}, {state}. Leak repair, drain cleaning, water heaters and more.', 'default_og' => 'img/hero-pipe-fitting.jpg',
        'ga4' => '', 'gtm' => '', 'fb_pixel' => '', 'consent_required' => '0',
        'gsc_verify' => '', 'bing_verify' => '', 'discourage' => '0', 'robots_extra' => '',
        'areas' => "Houston\nSugar Land\nKaty\nThe Woodlands\nPearland\nCypress\nSpring\nPasadena",
        'tz' => 'America/Chicago',
    ];
}
function c(string $k): string {
    static $cache = null;
    if ($cache === null) {
        $cache = defaults();
        foreach (db()->query("SELECT k,v FROM content WHERE k NOT LIKE '\\_%' ESCAPE '\\'") as $r) $cache[$r['k']] = $r['v'];
        if (!empty($cache['tz'])) @date_default_timezone_set($cache['tz']);
    }
    return $cache[$k] ?? '';
}
function set_setting(string $k, string $v): void {
    db()->prepare("INSERT INTO content(k,v) VALUES(?,?) ON CONFLICT(k) DO UPDATE SET v=excluded.v")->execute([$k, $v]);
}
function areas_list(): array { return array_values(array_filter(array_map('trim', preg_split('/\R/', c('areas'))))); }

function slugify(string $s): string { $s = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $s), '-')); return $s ?: 'page'; }
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function client_ip(): string { return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'; }
function now(): string { return date('Y-m-d H:i:s'); }

function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); }
function check_csrf(): void {
    $t = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? '');
    if (!hash_equals($_SESSION['csrf'] ?? '', $t)) { http_response_code(400); exit('Bad request'); }
}
function is_admin(): bool {
    if (empty($_SESSION['admin'])) return false;
    if (time() - ($_SESSION['last'] ?? 0) > IDLE_SECONDS) { $_SESSION = []; return false; }
    $_SESSION['last'] = time();
    return true;
}
function require_admin(): void {
    if (!is_admin()) { header('Location: login.php'); exit; }
    header('X-Robots-Tag: noindex, nofollow'); header('Cache-Control: no-store');
}
function log_act(string $action, string $detail = ''): void {
    $u = $_SESSION['username'] ?? '';
    db()->prepare("INSERT INTO activity(at,user,ip,action,detail) VALUES(?,?,?,?,?)")->execute([now(), $u, client_ip(), $action, mb_substr($detail, 0, 500)]);
}

// ---- login throttling: 5 wrong tries => 15 min lock, per IP and per account
function login_locked(string $username): bool {
    $since = time() - 900;
    $q = db()->prepare("SELECT COUNT(*) FROM login_attempts WHERE ok=0 AND at>? AND ip=?"); $q->execute([$since, client_ip()]);
    if ($q->fetchColumn() >= 5) return true;
    $q = db()->prepare("SELECT COUNT(*) FROM login_attempts WHERE ok=0 AND at>? AND username=?"); $q->execute([$since, $username]);
    return $q->fetchColumn() >= 5;
}
function login_attempt(string $username, string $password): bool {
    if (login_locked($username)) return false;
    $q = db()->prepare("SELECT * FROM users WHERE username=?"); $q->execute([$username]); $u = $q->fetch();
    // always run a hash verify so timing is the same for unknown users
    $ok = password_verify($password, $u['hash'] ?? '$2y$10$abcdefghijklmnopqrstuuxM6xv1w8l5k3Wd4eQy7Zr0QmG1y0Yh6');
    $ok = $ok && $u;
    db()->prepare("INSERT INTO login_attempts(ip,username,ok,at) VALUES(?,?,?,?)")->execute([client_ip(), $username, $ok ? 1 : 0, time()]);
    if ($ok) {
        session_regenerate_id(true);
        $_SESSION['admin'] = $u['id']; $_SESSION['username'] = $u['username']; $_SESSION['last'] = time();
        db()->prepare("DELETE FROM login_attempts WHERE username=? OR ip=?")->execute([$username, client_ip()]);
        log_act('login', 'success');
    } else log_act('login_failed', $username);
    return (bool)$ok;
}

const STATUSES = ['new' => 'New', 'contacted' => 'Contacted', 'quoted' => 'Quoted', 'won' => 'Won', 'lost' => 'Lost', 'sold' => 'Sold to partner'];
const LEAD_SOURCES = ['form' => 'Website form', 'call' => 'Phone call', 'whatsapp' => 'WhatsApp', 'other' => 'Other'];
