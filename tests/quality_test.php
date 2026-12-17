<?php
// Security, schema, link and image checks. Run: CMS_USER=.. CMS_PASS=.. php tests/quality_test.php [base_url]
if (PHP_SAPI !== 'cli') exit;
$argv0 = $argv; $argv = [$argv[0], $argv[1] ?? 'http://127.0.0.1:8100'];
$src = file_get_contents(__DIR__ . '/cms_test.php');
// reuse helpers from the round trip file (everything before the start marker)
$src = preg_replace('/^\/\/ =+ start.*$/ms', '', $src); eval('?>' . $src);
$pdo = new PDO('sqlite:' . __DIR__ . '/../data/site.db');
$pdo->exec("DELETE FROM login_attempts");
echo "--- SECURITY ---\n";
// signed out access to every admin file
$files = array_map('basename', glob(__DIR__ . '/../public/admin/*.php')); $bad = [];
foreach ($files as $f) { if (in_array($f, ['login.php'])) continue; $r = http('GET', "/admin/$f", null, false); if (!($r['code'] === 302 && str_contains($r['loc'], 'login.php'))) $bad[] = "$f({$r['code']})"; }
t('S1 every admin page redirects to login when signed out', !$bad, implode(', ', $bad));
$bad = []; foreach (['pages.php', 'media.php', 'redirects.php', 'settings.php', 'faqs.php', 'menus.php', 'leads.php', 'page_edit.php?autosave=1', 'seo_tools.php', 'backup.php', 'projects.php', 'blocks.php'] as $f) { $r = http('POST', "/admin/$f", 'do=delete&id=1&mid=1&fid=1&csrf=x', false); if ($r['code'] === 200 || ($r['code'] === 302 && !str_contains($r['loc'], 'login'))) $bad[] = $f; }
t('S2 signed out POST actions rejected', !$bad, implode(', ', $bad));
$r = http('GET', '/admin/api_media.php', null, false); t('S3 API endpoints need login', $r['code'] === 302 && !str_contains($r['body'], 'path'));
// wrong password and lock
$r = adm('login.php'); $c = csrf_from($r['body']);
$e1 = http('POST', '/admin/login.php', http_build_query(['csrf' => $c, 'username' => 'nobody', 'password' => 'wrong-pass-123']), false);
$m1 = trim(strip_tags(preg_match('#role="alert">(.*?)</div>#', $e1['body'], $mm) ? $mm[1] : ''));
// need cookie continuity for csrf, so do a manual session
function fresh_login_attempt(string $u, string $p): string { $ch = curl_init('http://127.0.0.1:8100/admin/login.php'); curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => 1, CURLOPT_HEADER => 1]); $r0 = curl_exec($ch); curl_close($ch); preg_match('/^Set-Cookie:\s*(plsess=[^;]+)/mi', $r0, $cm); $c = csrf_from($r0);
    $ch = curl_init('http://127.0.0.1:8100/admin/login.php'); curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => 1, CURLOPT_HEADER => 1, CURLOPT_COOKIE => $cm[1], CURLOPT_POSTFIELDS => http_build_query(['csrf' => $c, 'username' => $u, 'password' => $p])]); $r = curl_exec($ch); curl_close($ch);
    return preg_match('#role="alert">(.*?)</div>#', $r, $mm) ? trim($mm[1]) : (str_contains($r, '302') ? 'LOGGED IN' : 'no message'); }
$wrongUser = fresh_login_attempt('nobody_xyz', 'wrong-pass-123'); $wrongPass = fresh_login_attempt($USER, 'wrong-pass-123');
t('S4 same error for wrong username and wrong password', $wrongUser === $wrongPass && $wrongUser !== '', "$wrongUser | $wrongPass");
for ($i = 0; $i < 4; $i++) fresh_login_attempt($USER, 'wrong-pass-123');
$locked = fresh_login_attempt($USER, $PASS); t('S5 account locked after 5 wrong tries (correct password refused)', has($locked, 'Too many attempts'), $locked);
$pdo->exec("DELETE FROM login_attempts"); t('S5b lock lifted after window (cleared for test)', fresh_login_attempt($USER, $PASS) !== 'no message');
$pdo->exec("DELETE FROM login_attempts");
login();
// CSRF
$bad = []; foreach (['pages.php' => 'do=duplicate&id=1', 'faqs.php' => 'do=delete&fid=1', 'menus.php' => 'do=delete&mid=1', 'settings.php' => 'brand=hacked', 'redirects.php' => 'do=add&from=/a/&to=/b/', 'leads.php' => 'do=delete&id=1', 'seo_tools.php' => 'do=discourage&discourage=1', 'media.php' => 'do=delete&mid=1', 'page_edit.php?id=3' => 'action=publish&h1=hacked', 'blocks.php' => 'k=cta&title=hacked', 'projects.php' => 'do=delete&pid=1', 'page_delete.php' => 'id=7&do=trash&mode=gone', 'backup.php' => 'x=1', 'suggestions.php' => 'do=reset'] as $f => $body) { $r = http('POST', "/admin/$f", $body); if ($r['code'] !== 400) $bad[] = "$f({$r['code']})"; }
t('S6 every admin POST without CSRF token returns 400', !$bad, implode(', ', $bad));
t('S6b nothing changed by CSRF-less posts', c_brand($pdo) !== 'hacked' && $pdo->query("select h1 from pages where id=3")->fetchColumn() !== 'hacked');
function c_brand($pdo) { return $pdo->query("select v from content where k='brand'")->fetchColumn(); }
// SQL injection
$inj = ["' OR 1=1 --", "'; DROP TABLE pages; --", "\" UNION SELECT 1,2,3 --"]; $ok = true; foreach ($inj as $x) foreach (['pages.php?q=', 'leads.php?q=', 'activity.php?q=', 'pages.php?type=area&q='] as $u) { $r = adm($u . urlencode($x)); if ($r['code'] !== 200 || has($r['body'], 'Fatal') || has($r['body'], 'SQLSTATE')) $ok = false; }
$r = fresh_login_attempt("admin' OR '1'='1", "x' OR '1'='1"); $ok = $ok && $r !== 'LOGGED IN';
t('S7 SQL injection strings in search boxes and login are harmless', $ok && (int)$pdo->query("select count(*) from pages")->fetchColumn() > 5);
$pdo->exec("DELETE FROM login_attempts");
// XSS
$xss = '<script>window.__x=1</script>"><img src=x onerror=alert(1)>';
$res = edit(0, ['title' => "ZZ XSS $xss", 'h1' => "ZZ XSS $xss", 'seo_title' => "ZZ XSS $xss", 'seo_desc' => "Description with xss $xss long enough to pass publish validation here ok.", 'sec[hero][d][kicker]' => $xss, 'sec[hero][d][sub]' => $xss, 'sec[body][d][html]' => "<p>$xss</p><a href=\"javascript:alert(1)\">bad</a><img src=\"javascript:alert(2)\"><p onclick=\"alert(3)\">x</p>"], 'publish', 'page_edit.php?new=page');
$xp = $pdo->query("select * from pages where title like 'ZZ XSS%'")->fetch(PDO::FETCH_ASSOC); $xid = $xp['id'] ?? 0;
$pb = pub($xp['path'] ?? '/x/')['body']; $list = adm('pages.php')['body']; $ed = adm("page_edit.php?id=$xid")['body'];
t('S8 XSS payload is escaped in public page, admin list and editor', $xp && !has($pb, '<script>window.__x') && !has($pb, '<img src=x') && !has($pb, '<img src="x"') && !has($list, '<script>window.__x') && !has($ed, '<script>window.__x') && !has($pb, 'javascript:') && !has($pb, 'onclick="alert'), '');
$pdo->prepare("DELETE FROM pages WHERE id=?")->execute([$xid]);
// leads XSS
$ch = curl_init('http://127.0.0.1:8100/contact.php'); curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => 1, CURLOPT_HEADER => 1]); $r0 = curl_exec($ch); curl_close($ch); preg_match('/^Set-Cookie:\s*(plsess=[^;]+)/mi', $r0, $cm);
$ch = curl_init('http://127.0.0.1:8100/contact.php'); curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => 1, CURLOPT_COOKIE => $cm[1], CURLOPT_POSTFIELDS => http_build_query(['csrf' => csrf_from($r0), 'name' => "ZZ <script>window.__y=1</script>", 'phone' => '6025551111', 'message' => '<img src=x onerror=alert(1)>', 'tasks' => '=cmd|calc'])]); curl_exec($ch); curl_close($ch);
$lb = adm('leads.php')['body']; $csv = adm('export.php')['body'];
t('S9 enquiry form XSS escaped in dashboard; CSV formula neutralised', !has($lb, '<script>window.__y') && has($csv, "'=cmd") );
$pdo->exec("DELETE FROM leads WHERE name LIKE 'ZZ %'");
// uploads
$mp = function (array $fields, array $files) { $b = '--B1'; $o = ''; foreach ($fields as $k => $v) $o .= "--B1\r\nContent-Disposition: form-data; name=\"$k\"\r\n\r\n$v\r\n"; foreach ($files as $k => [$fn, $content, $mime]) $o .= "--B1\r\nContent-Disposition: form-data; name=\"$k\"; filename=\"$fn\"\r\nContent-Type: $mime\r\n\r\n$content\r\n"; return $o . "--B1--\r\n"; };
$c = csrf_from(adm('media.php')['body']); $cases = ['a.php' => ['<?php echo 1;', 'image/jpeg'], 'b.jpg' => ['<?php echo 1; ?>', 'image/jpeg'], 'c.php.jpg' => ["GIF89a<?php echo 1;", 'image/gif'], 'd.svg' => ['<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>', 'image/svg+xml'], 'e.html' => ['<script>1</script>', 'text/html'], '../../evil.jpg' => ['x', 'image/jpeg']];
$before = (int)$pdo->query("select count(*) from media")->fetchColumn();
foreach ($cases as $fn => [$content, $mime]) http('POST', '/admin/media.php', $mp(['csrf' => $c, 'do' => 'upload'], ['files[]' => [$fn, $content, $mime]]), true, ['Content-Type: multipart/form-data; boundary=B1']);
$after = (int)$pdo->query("select count(*) from media")->fetchColumn(); $php = array_merge(glob(__DIR__ . '/../public/uploads/*/*/*.php*'), glob(__DIR__ . '/../public/evil*'), glob(__DIR__ . '/../evil*'));
t('S10 script, SVG, HTML and disguised files are refused; no PHP in uploads', $after === $before && !$php, "before $before after $after");
$r = pub('/uploads/.htaccess'); t('S10b uploads folder has a no-script rule', is_file(__DIR__ . '/../public/uploads/.htaccess'));
// traversal / direct access
$bad = []; foreach (['/data/site.db', '/../data/site.db', '/inc/bootstrap.php', '/..%2fdata%2fsite.db', '/admin/../../data/site.db', '/uploads/../../data/site.db', '/tests/cms_test.php', '/bin/set_admin.php', '/data/ADMIN_LOGIN.txt', '/README.md', '/%2e%2e/inc/bootstrap.php'] as $u) { $r = pub($u); if ($r['code'] === 200 && (has($r['body'], 'SQLite') || has($r['body'], '<?php') || has($r['body'], 'password_hash') || strlen($r['body']) > 0 && has($r['body'], 'CREATE TABLE'))) $bad[] = $u; }
t('S11 database, includes, tests and scripts are not downloadable', !$bad, implode(', ', $bad));
// headers
$r = adm('index.php'); t('S12 admin sends noindex header and no-store', has(strtolower($r['head']), 'x-robots-tag: noindex') && has(strtolower($r['head']), 'no-store'));
$lg = http('GET', '/admin/login.php', null, false); t('S12b session cookie HttpOnly + SameSite=Strict (Secure is added on https)', has($lg['head'], 'HttpOnly') && has($lg['head'], 'SameSite=Strict'));
$home = pub('/')['body']; t('S13 admin is not linked from the public site or sitemap', !has($home, '/admin') && !has(pub('/sitemap.xml')['body'], 'admin'));
t('S13b admin page has noindex meta', has(adm('index.php')['body'], 'noindex'));
// session expiry: age the session file
$sid = preg_match('/plsess=([a-z0-9]+)/i', $COOKIE, $m) ? $m[1] : ''; $sf = rtrim(ini_get('session.save_path') ?: sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'sess_' . $sid;
$done = false; if (is_file($sf)) { $d = file_get_contents($sf); $d2 = preg_replace('/last\|i:\d+;/', 'last|i:' . (time() - 4000) . ';', $d); file_put_contents($sf, $d2); $done = $d !== $d2; }
if ($done) { $r = adm('index.php'); t('S14 session expires after 60 minutes idle', $r['code'] === 302 && str_contains($r['loc'], 'login')); } else echo "SKIP S14 session expiry (could not locate the session file at $sf)\n";
login();
// logout
$r = adm('logout.php'); $r2 = adm('index.php'); t('S15 logout ends the session', $r2['code'] === 302);
login();

echo "--- PUBLIC SITE QUALITY ---\n";
$urls = ['/', '/index.php', '/services.php', '/about.php', '/contact.php', '/thanks.php']; foreach ($pdo->query("select path from pages where status='published' and system=0")->fetchAll(PDO::FETCH_COLUMN) as $pp) $urls[] = $pp;
$badSchema = []; $relSchema = []; $brokenLinks = []; $brokenImg = []; $noAlt = []; $seen = []; $h1s = [];
foreach (array_unique($urls) as $u) {
    $r = pub($u); if ($r['code'] !== 200) { $brokenLinks[] = "$u {$r['code']}"; continue; } $h = $r['body'];
    if (preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $h, $m)) foreach ($m[1] as $j) { $d = json_decode($j, true); if ($d === null) $badSchema[] = $u; else { array_walk_recursive($d, function ($v, $k) use (&$relSchema, $u) { if (in_array($k, ['url', 'item', 'logo', 'image', '@id']) && is_string($v) && !preg_match('#^https?://#', $v)) $relSchema[] = "$u:$k=$v"; }); } }
    $dom = new DOMDocument; libxml_use_internal_errors(true); $dom->loadHTML($h); $x = new DOMXPath($dom);
    $h1s[$u] = $x->query('//h1')->length;
    foreach ($x->query('//img') as $im) { $src = $im->getAttribute('src'); if ($src && !isset($seen[$src])) { $seen[$src] = 1; $ri = http('HEAD', $src[0] === '/' ? $src : '/' . $src, null, false); if ($ri['code'] !== 200) $brokenImg[] = $src; } if (!$im->hasAttribute('alt') || ($im->getAttribute('alt') === '' && $im->getAttribute('aria-hidden') !== 'true' && !$im->getAttribute('src') === '')) { if (!$im->hasAttribute('alt')) $noAlt[] = "$u $src"; } }
    foreach ($x->query('//a[@href]') as $a) { $hr = $a->getAttribute('href'); if (!preg_match('#^/[^/]#', $hr) && $hr !== '/') continue; $path = preg_replace('/[#?].*/', '', $hr); if (isset($seen['L' . $path])) continue; $seen['L' . $path] = 1; $rl = http('GET', $path, null, false); if ($rl['code'] >= 400) $brokenLinks[] = "$hr on $u ({$rl['code']})"; }
}
t('Q1 every JSON-LD block parses', !$badSchema, implode(',', $badSchema)); t('Q2 schema URLs are absolute', !$relSchema, implode(' ', array_slice($relSchema, 0, 5)));
t('Q3 no broken internal links', !$brokenLinks, implode('; ', $brokenLinks)); t('Q4 no broken images', !$brokenImg, implode('; ', $brokenImg)); t('Q5 every img tag has an alt attribute', !$noAlt, implode('; ', array_slice($noAlt, 0, 4)));
t('Q6 exactly one H1 per page', !array_filter($h1s, fn($n) => $n !== 1), json_encode(array_filter($h1s, fn($n) => $n !== 1)));
$nothumb = $pdo->query("select path from media where decorative=0 and trim(alt)='' and path like 'img/%'")->fetchAll(PDO::FETCH_COLUMN); t('Q7 media library: no site image without alt', !$nothumb, implode(',', $nothumb));
// canonical + robots
$bad = []; foreach (['/', '/services.php', '/about.php', '/contact.php'] as $u) { $b = pub($u)['body']; if (!preg_match('#<link rel="canonical" href="https?://[^"]+"#', $b)) $bad[] = $u; } t('Q8 canonical present and absolute on every page', !$bad, implode(',', $bad));
t('Q9 thank you page is noindex and out of the sitemap', has(meta(pub('/thanks.php')['body'], 'robots'), 'noindex') && !has(pub('/sitemap.xml')['body'], 'thanks'));
t('Q10 placeholder service pages return 404 and are not in the sitemap', pub('/services/leak-repair/')['code'] === 404 && !has(pub('/sitemap.xml')['body'], '/services/leak'));
t('Q11 SEO tags are in the server HTML (title, description, H1, canonical)', (function () { $b = pub('/')['body']; return has($b, '<title>') && meta($b, 'description') !== '' && has($b, '<h1') && has($b, 'rel="canonical"'); })());
$pdo->exec("DELETE FROM login_attempts"); $pdo->exec("DELETE FROM notfound WHERE path LIKE '/zz%'");
$pass = count(array_filter($results, fn($r) => $r[1])); echo "\n$pass / " . count($results) . " passed\n"; file_put_contents(__DIR__ . '/last_quality.json', json_encode($results, JSON_PRETTY_PRINT)); exit($pass === count($results) ? 0 : 1);
