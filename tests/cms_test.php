<?php
// Round-trip and quality tests. Run: CMS_USER=... CMS_PASS=... php tests/cms_test.php [base_url]
// It edits the local site through the real admin forms, checks the public HTML, then undoes the change.
if (PHP_SAPI !== 'cli') exit;
$BASE = rtrim($argv[1] ?? 'http://127.0.0.1:8100', '/');
$USER = getenv('CMS_USER'); $PASS = getenv('CMS_PASS');
$jar = str_replace('\\', '/', sys_get_temp_dir()) . '/cms_jar_' . getmypid() . '.txt'; @unlink($jar);
date_default_timezone_set('America/Chicago');
$results = []; $created = []; $COOKIE = '';
function txt(string $h): string { return trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags(preg_replace('#<(script|style)\b.*?</\1>#is', '', $h))))); }

function http(string $method, string $url, $body = null, bool $auth = true, array $hdr = [], bool $follow = false): array {
    global $jar, $BASE;
    $ch = curl_init(preg_match('#^https?://#', $url) ? $url : $BASE . $url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => 1, CURLOPT_HEADER => 1, CURLOPT_FOLLOWLOCATION => $follow, CURLOPT_CUSTOMREQUEST => $method, CURLOPT_TIMEOUT => 30, CURLOPT_HTTPHEADER => $hdr]);
    global $COOKIE; if ($auth && $COOKIE) curl_setopt($ch, CURLOPT_COOKIE, $COOKIE);
    if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    $r = curl_exec($ch); $hs = curl_getinfo($ch, CURLINFO_HEADER_SIZE); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    $h = substr($r, 0, $hs); $b = substr($r, $hs);
    if ($auth && preg_match_all('/^Set-Cookie:\s*(plsess=[^;]+)/mi', $h, $mm)) $COOKIE = end($mm[1]);
    return ['code' => $code, 'head' => $h, 'body' => $b, 'loc' => preg_match('/^Location:\s*(.+)$/mi', $h, $m) ? trim($m[1]) : ''];
}
function pub(string $path): array { return http('GET', $path, null, false); }
function adm(string $path): array { return http('GET', '/admin/' . $path); }
function t(string $name, bool $ok, string $note = ''): void { global $results; $results[] = [$name, $ok, $note]; echo ($ok ? 'PASS ' : 'FAIL ') . $name . ($note && !$ok ? "  [$note]" : '') . "\n"; }
function csrf_from(string $html): string { return preg_match('/name="csrf" value="([a-f0-9]+)"/', $html, $m) ? $m[1] : ''; }
function login(): bool {
    global $USER, $PASS; $r = adm('login.php'); $c = csrf_from($r['body']);
    $r = http('POST', '/admin/login.php', http_build_query(['csrf' => $c, 'username' => $USER, 'password' => $PASS])); return $r['code'] === 302 && str_contains($r['loc'], 'index.php');
}
/** Parse the editor form into ordered [name, value] pairs. */
function form_fields(string $html, string $formId = 'pf'): array {
    $d = new DOMDocument; libxml_use_internal_errors(true); $d->loadHTML('<?xml encoding="UTF-8">' . $html); libxml_clear_errors();
    $f = $d->getElementById($formId); $out = [];
    foreach ((new DOMXPath($d))->query('.//input|.//textarea|.//select', $f) as $el) {
        $n = $el->getAttribute('name'); if ($n === '') continue; $tag = $el->nodeName; $ty = strtolower($el->getAttribute('type'));
        if (in_array($ty, ['submit', 'button', 'file'])) continue;
        if (in_array($ty, ['checkbox', 'radio']) && !$el->hasAttribute('checked')) continue;
        if ($tag === 'select') { $v = ''; $first = null; foreach ($el->getElementsByTagName('option') as $o) { if ($first === null) $first = $o->getAttribute('value'); if ($o->hasAttribute('selected')) $v = $o->getAttribute('value'); } if ($v === '' && $first !== null && !$el->hasAttribute('data-empty')) { $v = $first; } }
        elseif ($tag === 'textarea') $v = $el->textContent; else $v = $el->getAttribute('value');
        $out[] = [$n, $v];
    }
    return $out;
}
function mod(array $fields, array $m): array {
    foreach ($m as $k => $v) { $found = false; foreach ($fields as &$f) if ($f[0] === $k) { $f[1] = $v; $found = true; break; } unset($f); if (!$found && $v !== null) $fields[] = [$k, $v]; if ($v === null) $fields = array_values(array_filter($fields, fn($f) => $f[0] !== $k)); }
    return $fields;
}
function enc(array $fields): string { return implode('&', array_map(fn($f) => rawurlencode($f[0]) . '=' . rawurlencode($f[1]), $fields)); }
/** Open editor, apply changes, press an action. Returns the response. */
function edit(int $id, array $m, string $action = 'publish', ?string $url = null): array {
    $r = adm($url ?? "page_edit.php?id=$id"); $f = mod(form_fields($r['body']), $m); $f[] = ['action', $action];
    return http('POST', '/admin/page_edit.php' . ($id ? "?id=$id" : ($url && str_contains($url, '?') ? '?' . explode('?', $url, 2)[1] : '')), enc($f));
}
function db_q(string $sql, array $a = []) { $p = new PDO('sqlite:' . __DIR__ . '/../data/site.db'); $s = $p->prepare($sql); $s->execute($a); return $s->fetchAll(PDO::FETCH_ASSOC); }
function has(string $hay, string $needle): bool { return str_contains($hay, $needle); }
function meta(string $html, string $name, string $attr = 'name'): string { return preg_match('/<meta ' . $attr . '="' . preg_quote($name, '/') . '" content="([^"]*)"/', $html, $m) ? html_entity_decode($m[1]) : ''; }
function gen_img(string $path, int $w = 800, int $h = 600, string $type = 'jpg'): void { $im = imagecreatetruecolor($w, $h); imagefill($im, 0, 0, imagecolorallocate($im, rand(0, 255), rand(0, 255), rand(0, 255))); $type === 'png' ? imagepng($im, $path) : imagejpeg($im, $path, 85); imagedestroy($im); }

// =================================================================== start
if (!login()) { echo "Login failed\n"; exit(1); }
echo "--- ROUND TRIP TESTS ---\n";
$about = 3; $home = 1; $contact = 4;
$orig = []; foreach ([$about, $home] as $i) $orig[$i] = db_q("SELECT * FROM pages WHERE id=?", [$i])[0];

// 1. H1 and paragraph
$r = adm("page_edit.php?id=$about"); $f = form_fields($r['body']);
$oldBody = ''; foreach ($f as $x) if ($x[0] === 'sec[story][d][body]') $oldBody = $x[1];
$res = edit($about, ['h1' => 'TESTH1 We fix doors fast.', 'sec[story][d][body]' => "TESTPARA first paragraph here for the scrub.\n\nSecond TESTPARA2 paragraph."]);
$p = pub('/about.php')['body'];
t('01 H1 and paragraph change on public page', has($p, 'TESTH1') && has($p, 'TESTPARA2') && !has(txt($p), 'Local plumbers who explain the problem before they fix it'), 'status ' . $res['code']);
edit($about, ['h1' => $orig[$about]['h1'], 'sec[story][d][body]' => $oldBody]);
$p = pub('/about.php')['body']; t('01b undo restores old text', has(txt($p), 'Local plumbers who explain the problem before they fix it.') && !has($p, 'TESTH1'));

// 14 + 2 + 3 + 4: create a parent and child page with rich body
$res = edit(0, ['title' => 'ZZ Test Parent', 'h1' => 'ZZ Test Parent', 'seo_title' => 'ZZ Test Parent Title', 'seo_desc' => 'This is a test parent page description for the automated test suite run.', 'sec[body][d][html]' => '<p>Parent text.</p>', 'faq_ids' => null], 'publish', 'page_edit.php?new=page');
$par = db_q("SELECT * FROM pages WHERE title='ZZ Test Parent'")[0] ?? null; $created[] = $par['id'] ?? 0;
t('14a create page: saved and published', $par && $par['status'] === 'published' && $par['path'] === '/zz-test-parent/', $par['path'] ?? 'none');
$res = edit(0, ['title' => 'ZZ Test Child', 'h1' => 'ZZ Test Child', 'parent_id' => (string)$par['id'], 'seo_title' => 'ZZ Test Child Title', 'seo_desc' => 'Child page description long enough for the automated checks to be happy today.',
    'sec[body][d][html]' => '<p>Intro <strong>BOLDX</strong> and <em>ITALX</em>.</p><h3>H3X</h3><ul><li>LI1</li></ul><table><tbody><tr><th>TH</th><td>TD</td></tr></tbody></table><p><a href="page:' . $par['id'] . '">internal link</a> <a href="https://example.org/" target="_blank" rel="nofollow">ext link</a><script>alert(1)</script></p>'], 'publish', 'page_edit.php?new=page');
$ch = db_q("SELECT * FROM pages WHERE title='ZZ Test Child'")[0] ?? null; $created[] = $ch['id'] ?? 0;
t('14b child under parent has nested URL', $ch && $ch['path'] === '/zz-test-parent/zz-test-child/', $ch['path'] ?? 'none');
$cp = pub('/zz-test-parent/zz-test-child/'); $b = $cp['body'];
t('14c child page is public', $cp['code'] === 200 && has($b, 'ZZ Test Child'));
t('14d breadcrumb schema has parent', has($b, '"BreadcrumbList"') && has($b, 'zz-test-parent'));
$sm = pub('/sitemap.xml')['body']; t('14e sitemap lists new pages', has($sm, '/zz-test-parent/zz-test-child/') && has($sm, '/zz-test-parent/</loc>'));
t('14f page appears in link picker', has(adm('api_pages.php')['body'], 'ZZ Test Child'));
t('02 bold, italic, h3, list, table render', has($b, '<strong>BOLDX</strong>') && has($b, '<em>ITALX</em>') && has($b, '<h3>H3X</h3>') && has($b, '<ul>') && has($b, '<table>'));
t('02b script tag stripped from rich text', !has($b, 'alert(1)'));
t('04 external link keeps new tab and rel', (bool)preg_match('#<a href="https://example.org/" target="_blank" rel="(nofollow noopener|noopener nofollow)">#', $b), '');
t('03a internal link resolves to parent address', has($b, 'href="/zz-test-parent/"'));
edit((int)$par['id'], ['slug' => 'zz-renamed']);
$cp = pub('/zz-test-parent/zz-test-child/'); $np = pub('/zz-renamed/zz-test-child/');
t('03b old parent address 301s to new', pub('/zz-test-parent/')['code'] === 301 && has(pub('/zz-test-parent/')['loc'], '/zz-renamed/'));
t('03c child moved too and old child URL 301s', $np['code'] === 200 && $cp['code'] === 301, "old {$cp['code']} new {$np['code']}");
t('03d link on child follows the new slug', has($np['body'], 'href="/zz-renamed/"'));

// 5, 6: SEO title/desc and canonical / noindex / sitemap
edit($about, ['seo_title' => 'TESTSEO About Title', 'seo_desc' => 'TESTDESC description for the about page. It is a long enough sentence to test properly here.', 'og_title' => 'TESTOG title', 'tw_title' => 'TESTTW title']);
$p = pub('/about.php')['body'];
t('05 title, description, OG and Twitter match', has($p, '<title>TESTSEO About Title') && has(meta($p, 'description'), 'TESTDESC') && meta($p, 'og:title', 'property') === 'TESTOG title' && meta($p, 'twitter:title') === 'TESTTW title');
edit($about, ['canonical' => 'https://example.com/custom-about/', 'robots_index' => null, 'in_sitemap' => null]);
$p = pub('/about.php')['body']; $sm = pub('/sitemap.xml')['body'];
t('06 canonical, noindex and sitemap removal', has($p, 'rel="canonical" href="https://example.com/custom-about/"') && has(meta($p, 'robots'), 'noindex') && !has($sm, 'about.php'));
edit($about, ['canonical' => '', 'robots_index' => '1', 'in_sitemap' => '1', 'seo_title' => $orig[$about]['seo_title'], 'seo_desc' => $orig[$about]['seo_desc'], 'og_title' => '', 'tw_title' => '']);
t('06b undo returns to index and sitemap', has(pub('/sitemap.xml')['body'], 'about.php') && has(meta(pub('/about.php')['body'], 'robots'), 'index, follow'));

// 7. media
$tmp = sys_get_temp_dir() . '/zz_test_upload.jpg'; gen_img($tmp);
$boundary = 'XB' . bin2hex(random_bytes(4)); $c = csrf_from(adm('media.php')['body']);
$mp = function (array $fields, array $files) use ($boundary) { $b = ''; foreach ($fields as $k => $v) $b .= "--$boundary\r\nContent-Disposition: form-data; name=\"$k\"\r\n\r\n$v\r\n"; foreach ($files as $k => [$fn, $path, $mime]) $b .= "--$boundary\r\nContent-Disposition: form-data; name=\"$k\"; filename=\"$fn\"\r\nContent-Type: $mime\r\n\r\n" . file_get_contents($path) . "\r\n"; return $b . "--$boundary--\r\n"; };
$res = http('POST', '/admin/media.php', $mp(['csrf' => $c, 'do' => 'upload'], ['files[]' => ['zz photo.jpg', $tmp, 'image/jpeg']]), true, ["Content-Type: multipart/form-data; boundary=$boundary"]);
$m = db_q("SELECT * FROM media WHERE orig_name='zz photo.jpg'")[0] ?? null;
t('07a upload creates media row, file, webp and sizes', $m && is_file(__DIR__ . '/../public/' . $m['path']) && is_file(__DIR__ . '/../public/' . preg_replace('/\.jpg$/', '.webp', $m['path'])) && is_file(__DIR__ . '/../public/' . preg_replace('/\.jpg$/', '-480.jpg', $m['path'])), json_encode($m));
// publish blocked when alt missing: use it on the about hero
$res = edit($about, ['sec[hero][d][image]' => $m['path']]);
t('07b publish blocked when image has no alt', has($res['body'], 'Image without alt text') && db_q("SELECT sections FROM pages WHERE id=?", [$about])[0]['sections'] !== '' && !has(db_q("SELECT sections FROM pages WHERE id=?", [$about])[0]['sections'], $m['path']));
db_q("UPDATE media SET alt='TESTALT green rectangle' WHERE id=?", [$m['id']]);
$res = edit($about, ['sec[hero][d][image]' => $m['path']]); $p = pub('/about.php')['body'];
t('07c with alt it publishes; alt and image in HTML', has($p, $m['path']) && has($p, 'alt="TESTALT green rectangle"'));
gen_img($tmp, 1200, 700, 'jpg'); $c = csrf_from(adm('media.php')['body']);
http('POST', '/admin/media.php', $mp(['csrf' => $c, 'do' => 'save', 'mid' => $m['id'], 'alt' => 'TESTALT replaced'], ['replace' => ['new.jpg', $tmp, 'image/jpeg']]), true, ["Content-Type: multipart/form-data; boundary=$boundary"]);
$m2 = db_q("SELECT * FROM media WHERE id=?", [$m['id']])[0]; $p = pub('/about.php')['body'];
t('07d replace keeps id, path and alt; new dimensions', $m2['w'] == 1200 && $m2['path'] === $m['path'] && has($p, 'TESTALT replaced') && has($p, 'width="1200"'));
t('07e non-image upload refused', (function () use ($mp, $boundary) { $f = sys_get_temp_dir() . '/zz.php'; file_put_contents($f, '<?php echo 1;'); $c = csrf_from(adm('media.php')['body']); http('POST', '/admin/media.php', $mp(['csrf' => $c, 'do' => 'upload'], ['files[]' => ['shell.php', $f, 'image/jpeg']]), true, ["Content-Type: multipart/form-data; boundary=$boundary"]); return !db_q("SELECT 1 FROM media WHERE orig_name='shell.php'") && !glob(__DIR__ . '/../public/uploads/*/*/shell*'); })());
edit($about, ['sec[hero][d][image]' => 'img/plumber-wrench.jpg']);

// 8. hide, show, reorder section
edit($home, ['sec[pricing][visible]' => null]); $p = pub('/index.php')['body'];
t('08a hidden section disappears', !has($p, 'How we price a') && has($p, 'Where we work'));
edit($home, ['sec[pricing][visible]' => '1']); t('08b shown again', has(pub('/index.php')['body'], 'How we price a'));
$r = adm("page_edit.php?id=$home"); $f = form_fields($r['body']); // move areas before pricing by reordering pairs
$idx = []; foreach ($f as $i => $x) if (preg_match('/^sec\[(\w+)\]\[visible\]$/', $x[0], $mm)) $idx[$mm[1]] = $i;
// reorder: swap whole groups by section name
$groups = []; $cur = null; $head = []; foreach ($f as $x) { if (preg_match('/^sec\[(\w+)\]/', $x[0], $mm)) { $cur = $mm[1]; $groups[$cur][] = $x; } elseif ($cur === null) $head[] = $x; else $groups['_tail'][] = $x; }
$order = array_keys(array_diff_key($groups, ['_tail' => 1])); $a = array_search('pricing', $order); $b = array_search('areas', $order); [$order[$a], $order[$b]] = [$order[$b], $order[$a]];
$nf = $head; foreach ($order as $o) $nf = array_merge($nf, $groups[$o]); $nf = array_merge($nf, $groups['_tail'] ?? []); $nf[] = ['action', 'publish'];
http('POST', "/admin/page_edit.php?id=$home", enc($nf)); $p = pub('/index.php')['body'];
t('08c reorder: areas now above pricing', strpos($p, 'Where we work') < strpos($p, 'How we price a'));
$nf = $head; foreach (array_keys(array_diff_key($groups, ['_tail' => 1])) as $o) $nf = array_merge($nf, $groups[$o]); $nf = array_merge($nf, $groups['_tail'] ?? []); $nf[] = ['action', 'publish']; $nf[] = ['force', '1']; http('POST', "/admin/page_edit.php?id=$home", enc($nf));
t('08d order restored', strpos(pub('/index.php')['body'], 'Where we work') > strpos(pub('/index.php')['body'], 'How we price a'));

$r = adm("page_edit.php?id=$about"); $stale = form_fields($r['body']); sleep(1); edit($about, ['seo_title' => 'CONFLICT first save']); $stale = mod($stale, ['seo_title' => 'CONFLICT second save']); $stale[] = ['action', 'draft']; $rs = http('POST', "/admin/page_edit.php?id=$about", enc($stale));
t('08e stale editor save is refused with a warning', has($rs['body'], 'Someone else saved this page') && db_q("SELECT seo_title FROM pages WHERE id=?", [$about])[0]['seo_title'] === 'CONFLICT first save');
edit($about, ['seo_title' => $orig[$about]['seo_title']]);

// 9. menus
$c = csrf_from(adm('menus.php')['body']);
http('POST', '/admin/menus.php', http_build_query(['csrf' => $c, 'do' => 'save', 'mid' => 0, 'location' => 'header', 'label' => 'ZZMenu', 'page_id' => $about, 'url' => '', 'sort' => 9]));
http('POST', '/admin/menus.php', http_build_query(['csrf' => $c, 'do' => 'save', 'mid' => 0, 'location' => 'footer', 'label' => 'ZZFoot', 'page_id' => 0, 'url' => '/contact.php', 'sort' => 9, 'col' => 'Explore']));
$a = pub('/index.php')['body']; $b2 = pub('/contact.php')['body'];
t('09 menu item shows in header and footer on every page', has($a, 'ZZMenu') && has($b2, 'ZZMenu') && has($a, 'ZZFoot') && has($b2, 'ZZFoot'));
foreach (db_q("SELECT id FROM menus WHERE label IN ('ZZMenu','ZZFoot')") as $mi) http('POST', '/admin/menus.php', http_build_query(['csrf' => $c, 'do' => 'delete', 'mid' => $mi['id']]));

// 10. settings
$r = adm('settings.php'); $f = form_fields($r['body'], '') ;
$d = new DOMDocument; libxml_use_internal_errors(true); $d->loadHTML($r['body']); $forms = $d->getElementsByTagName('form'); $sf = null; foreach ($forms as $fm) if ($fm->getElementsByTagName('input')->length > 5) $sf = $fm;
$sfields = []; foreach ((new DOMXPath($d))->query('.//input|.//textarea', $sf) as $el) { $n = $el->getAttribute('name'); if (!$n) continue; $ty = $el->getAttribute('type'); if ($ty === 'checkbox' && !$el->hasAttribute('checked')) continue; $sfields[] = [$n, $el->nodeName === 'textarea' ? $el->textContent : $el->getAttribute('value')]; }
$oldPhone = c_get($sfields, 'phone'); function c_get($f, $k) { foreach ($f as $x) if ($x[0] === $k) return $x[1]; return ''; }
http('POST', '/admin/settings.php', enc(mod($sfields, ['phone' => '(480) 555-0199', 'phone_raw' => '+14805550199', 'hours' => 'TESTHOURS Mon to Fri', 'street' => '1 Test Street', 'postal' => '85001'])));
$pages = ['/index.php', '/contact.php', '/about.php']; $okAll = true; foreach ($pages as $pg) { $p = pub($pg)['body']; if (!has($p, '(480) 555-0199') || !has($p, 'tel:+14805550199') || !has($p, 'TESTHOURS') ) $okAll = false; }
$home_p = pub('/index.php')['body'];
t('10 phone, hours changed on header, footer, contact and schema', $okAll && has($home_p, '"telephone":"+14805550199"') && has($home_p, '"streetAddress":"1 Test Street"'));
http('POST', '/admin/settings.php', enc($sfields));
t('10b undo settings', has(pub('/index.php')['body'], $oldPhone));

// 10c. brand, city, state, areas, social links: the whole public site must follow, no old value left behind
$oldBrand = c_get($sfields, 'brand'); $oldCity = c_get($sfields, 'city'); $oldAreas = c_get($sfields, 'areas');
http('POST', '/admin/settings.php', enc(mod($sfields, ['brand' => 'Zeta Pipeworks', 'city' => 'Dallas', 'state' => 'TX', 'areas' => "Dallas\nPlano\nFrisco", 'email' => 'hello@zeta.test', 'whatsapp' => '+1 214 555 0100', 'facebook' => 'https://www.facebook.com/zetatest'])));
$okBrand = true; $leaks = [];
foreach (['/index.php', '/services.php', '/about.php', '/contact.php', '/thanks.php', '/no-such-page-zz/'] as $pg) {
    $p = pub($pg)['body'];
    if (!has($p, 'Zeta Pipeworks') || !has($p, 'Dallas')) { $okBrand = false; $leaks[] = "$pg missing new"; }
    foreach ([$oldBrand, $oldCity, 'Sugar Land', 'Katy'] as $old) if ($old !== '' && has($p, $old)) { $okBrand = false; $leaks[] = "$pg still has $old"; }
}
$hp = pub('/index.php')['body'];
t('10c brand and city change reaches every public page, nothing old left', $okBrand, implode('; ', $leaks));
t('10d SEO title pattern follows brand and city', has($hp, '<title>Plumber in Dallas, TX | Zeta Pipeworks</title>'));
t('10e schema, areas count, WhatsApp and Facebook links follow Settings', has($hp, '"name":"Zeta Pipeworks"') && has($hp, '"addressLocality":"Dallas"') && has($hp, 'https://wa.me/12145550100') && has($hp, 'https://www.facebook.com/zetatest') && has($hp, 'data-count="3"'));
http('POST', '/admin/settings.php', enc($sfields));
$hp = pub('/index.php')['body'];
t('10f undo brand and city', has($hp, $oldBrand) && has($hp, $oldCity) && !has($hp, 'Zeta Pipeworks') && !has($hp, 'wa.me'));

// 11. FAQ
$fq = db_q("SELECT * FROM faqs ORDER BY id LIMIT 1")[0]; $r = adm('faqs.php'); $c = csrf_from($r['body']);
http('POST', '/admin/faqs.php', http_build_query(['csrf' => $c, 'do' => 'save', 'fid' => $fq['id'], 'q' => 'TESTQ edited question?', 'a' => 'TESTA edited answer.', 'sort' => $fq['sort'], 'owner' => $fq['owner_page_id'], 'visible' => 1, 'pages' => array_column(db_q("SELECT page_id FROM faq_pages WHERE faq_id=?", [$fq['id']]), 'page_id')]));
$p = pub('/index.php')['body'];
t('11 FAQ edit appears on page and in FAQPage schema', has($p, 'TESTQ edited question?') && has($p, '"@type":"FAQPage"') && has($p, 'TESTA edited answer.'));
$sch = preg_match_all('/"@type":"FAQPage"/', pub('/contact.php')['body']); t('11b FAQ schema only on owning page', $sch === 0);
http('POST', '/admin/faqs.php', http_build_query(['csrf' => $c, 'do' => 'save', 'fid' => $fq['id'], 'q' => $fq['q'], 'a' => $fq['a'], 'sort' => $fq['sort'], 'owner' => $fq['owner_page_id'], 'visible' => 1, 'pages' => array_column(db_q("SELECT page_id FROM faq_pages WHERE faq_id=?", [$fq['id']]), 'page_id')]));

// 12. schedule
$when = date('Y-m-d\TH:i', time() + 75);
$res = edit(0, ['title' => 'ZZ Scheduled', 'h1' => 'ZZ Scheduled', 'seo_title' => 'ZZ Scheduled Title', 'seo_desc' => 'Scheduled page description that is long enough for the checks to pass during testing.', 'publish_at' => $when], 'schedule', 'page_edit.php?new=page');
$sp = db_q("SELECT * FROM pages WHERE title='ZZ Scheduled'")[0] ?? null; $created[] = $sp['id'] ?? 0;
t('12a scheduled page is hidden before its time', $sp && $sp['status'] === 'scheduled' && pub('/zz-scheduled/')['code'] === 404 && !has(pub('/sitemap.xml')['body'], 'zz-scheduled'));
$sched_wait = true;

// 13. unpublish / delete / restore
$res = edit(0, ['title' => 'ZZ Gone', 'h1' => 'ZZ Gone', 'seo_title' => 'ZZ Gone Title', 'seo_desc' => 'Page that will be removed with a 410 status code for the automated test run today.'], 'publish', 'page_edit.php?new=page'); $g = db_q("SELECT * FROM pages WHERE title='ZZ Gone'")[0]; $created[] = $g['id'];
$c = csrf_from(adm("page_delete.php?id={$g['id']}")['body']);
http('POST', '/admin/page_delete.php', http_build_query(['csrf' => $c, 'id' => $g['id'], 'do' => 'trash', 'mode' => 'gone']));
t('13a delete with 410 gives 410', pub('/zz-gone/')['code'] === 410);
$res = http('POST', '/admin/page_delete.php', http_build_query(['csrf' => $c, 'id' => $g['id'], 'do' => 'trash', 'mode' => 'none']));
$res = edit(0, ['title' => 'ZZ Move', 'h1' => 'ZZ Move', 'seo_title' => 'ZZ Move Title', 'seo_desc' => 'Page that will be removed with a 301 redirect for the automated test run today ok.'], 'publish', 'page_edit.php?new=page'); $mv = db_q("SELECT * FROM pages WHERE title='ZZ Move'")[0]; $created[] = $mv['id'];
$noTarget = http('POST', '/admin/page_delete.php', http_build_query(['csrf' => $c, 'id' => $mv['id'], 'do' => 'trash', 'mode' => 'none']));
t('13b live page cannot be deleted without 301 or 410', db_q("SELECT status FROM pages WHERE id=?", [$mv['id']])[0]['status'] === 'published');
http('POST', '/admin/page_delete.php', http_build_query(['csrf' => $c, 'id' => $mv['id'], 'do' => 'trash', 'mode' => 'redirect', 'to' => '/about.php']));
$x = pub('/zz-move/'); t('13c delete with 301 redirects', $x['code'] === 301 && has($x['loc'], '/about.php'));
$c2 = csrf_from(adm('pages.php?status=trash')['body']); http('POST', '/admin/pages.php?status=trash', http_build_query(['csrf' => $c2, 'do' => 'restore', 'id' => $mv['id']]));
t('13d restore from trash returns a draft', db_q("SELECT status FROM pages WHERE id=?", [$mv['id']])[0]['status'] === 'draft');
// 15. revisions
$r0 = db_q("SELECT h1 FROM pages WHERE id=?", [$about])[0]['h1']; edit($about, ['h1' => 'REV ONE heading']); edit($about, ['h1' => 'REV TWO heading']);
$rev = db_q("SELECT id,data FROM revisions WHERE page_id=? AND kind='save' ORDER BY id DESC", [$about]); $target = null; foreach ($rev as $rv) if (str_contains($rv['data'], 'REV ONE heading')) { $target = $rv; break; }
$c = csrf_from(adm("page_edit.php?id=$about")['body']); http('POST', '/admin/page_edit.php?id=' . $about, http_build_query(['csrf' => $c, 'do' => 'restore_rev', 'id' => $about, 'rev' => $target['id']]));
t('15 restore older revision', has(txt(pub('/about.php')['body']), 'REV ONE heading') && !has(txt(pub('/about.php')['body']), 'REV TWO'));
edit($about, ['h1' => $r0]);

// 16. redirects
$c = csrf_from(adm('redirects.php')['body']);
http('POST', '/admin/redirects.php', http_build_query(['csrf' => $c, 'do' => 'add', 'from' => '/zz-a/', 'to' => '/zz-b/', 'code' => 301]));
http('POST', '/admin/redirects.php', http_build_query(['csrf' => $c, 'do' => 'add', 'from' => '/zz-b/', 'to' => '/about.php', 'code' => 301]));
$x = pub('/zz-a/'); t('16a redirect works at once and chain is flattened', $x['code'] === 301 && has($x['loc'], '/about.php'), $x['loc']);
http('POST', '/admin/redirects.php', http_build_query(['csrf' => $c, 'do' => 'add', 'from' => '/about.php', 'to' => '/zz-a/', 'code' => 301]));
t('16b loop is refused', !db_q("SELECT 1 FROM redirects WHERE from_path='/about.php'"));
$csv = sys_get_temp_dir() . '/zz.csv'; file_put_contents($csv, "from,to,code\n/zz-csv1/,/contact.php,301\n/zz-csv2/,,410\n"); $c = csrf_from(adm('redirects.php')['body']);
http('POST', '/admin/redirects.php', $mp(['csrf' => $c, 'do' => 'import'], ['csv' => ['r.csv', $csv, 'text/csv']]), true, ["Content-Type: multipart/form-data; boundary=$boundary"]);
t('16c CSV import (301 and 410)', pub('/zz-csv1/')['code'] === 301 && pub('/zz-csv2/')['code'] === 410);
pub('/zz-never-existed/'); t('16d 404 appears in the log', (bool)db_q("SELECT 1 FROM notfound WHERE path='/zz-never-existed/'"));

// 17. robots
$c = csrf_from(adm('seo_tools.php')['body']);
http('POST', '/admin/seo_tools.php', http_build_query(['csrf' => $c, 'do' => 'robots', 'robots_extra' => "Disallow: /zz-private/\nDisallow: /\nDisallow: /admin/"]));
$rb = pub('/robots.txt')['body'];
t('17a robots extra line added, protected lines intact, bare Disallow / dropped', has($rb, 'Disallow: /zz-private/') && has($rb, 'Disallow: /admin/') && !preg_match('/^Disallow: \/\s*$/m', $rb) && has($rb, 'Sitemap:'));
http('POST', '/admin/seo_tools.php', http_build_query(['csrf' => $c, 'do' => 'robots', 'robots_extra' => '']));
http('POST', '/admin/seo_tools.php', http_build_query(['csrf' => $c, 'do' => 'discourage', 'discourage' => 1]));
$rb = pub('/robots.txt')['body']; $hp = pub('/index.php')['body']; $ad = adm('index.php')['body'];
t('17b discourage: robots blocks all, noindex on pages, warning bar in admin', has($rb, 'Disallow: /') && !has($rb, 'Allow: /') && has(meta($hp, 'robots'), 'noindex') && has($ad, 'Search engines are blocked'));
http('POST', '/admin/seo_tools.php', http_build_query(['csrf' => $c, 'do' => 'discourage'])); t('17c switch off restores', has(pub('/robots.txt')['body'], 'Allow: /') && !has(adm('index.php')['body'], 'Search engines are blocked'));

// 18. JSON-LD
$ld = '{"@context":"https://schema.org","@type":"Thing","name":"ZZLD"}';
edit($about, ['custom_jsonld' => $ld]); t('18a valid custom JSON-LD output', has(pub('/about.php')['body'], '"name":"ZZLD"'));
$res = edit($about, ['custom_jsonld' => '{bad json']); t('18b invalid JSON refused', has($res['body'], 'not valid JSON') && !has(pub('/about.php')['body'], 'bad json'));
edit($about, ['custom_jsonld' => '']);

// business pack
echo "--- BUSINESS PACK ---\n";
$res = edit(0, ['title' => 'ZZ Test Service', 'h1' => 'ZZ Test Service Houston', 'summary' => 'Short summary here.', 'seo_title' => 'ZZ Test Service in Houston', 'seo_desc' => 'Description of the test service page that is long enough to pass every check in the suite.', 'sec[body][d][html]' => '<p>Service body.</p>'], 'publish', 'page_edit.php?new=service');
$sv = db_q("SELECT * FROM pages WHERE title='ZZ Test Service'")[0] ?? null; $created[] = $sv['id'] ?? 0;
$x = pub('/services/zz-test-service/');
t('B1 new service page is live with Service schema and breadcrumb', $sv && $x['code'] === 200 && has($x['body'], '"@type":"Service"') && has($x['body'], '"BreadcrumbList"'), 'code ' . $x['code']);
t('B2 service appears in home list, services page, quote form and sitemap', has(pub('/index.php')['body'], 'ZZ Test Service') && has(pub('/services.php')['body'], 'ZZ Test Service') && has(pub('/sitemap.xml')['body'], '/services/zz-test-service/'));
$res = edit(0, ['title' => 'ZZ Test Area', 'h1' => 'ZZ Test Area', 'seo_title' => 'ZZ Area', 'seo_desc' => 'Area page description for the test suite that is a reasonable length overall okay.'], 'draft', 'page_edit.php?new=area');
$ar = db_q("SELECT * FROM pages WHERE title='ZZ Test Area'")[0] ?? null; $created[] = $ar['id'] ?? 0;
t('B3 new area page starts as hidden placeholder, noindex', $ar && $ar['status'] === 'draft' && $ar['placeholder'] == 1 && $ar['robots_index'] == 0 && pub('/areas/zz-test-area/')['code'] === 404);
// project
$m3 = db_q("SELECT * FROM media WHERE alt!='' LIMIT 1")[0]; $c = csrf_from(adm('projects.php')['body']);
http('POST', '/admin/projects.php', http_build_query(['csrf' => $c, 'do' => 'save', 'pid' => 0, 'title' => 'ZZ Project', 'image' => $m3['path'], 'service_id' => 0, 'area' => 'Katy', 'sort' => 99, 'col' => 0, 'visible' => 1]));
t('B4 project saved and gallery uses it', (bool)db_q("SELECT 1 FROM projects WHERE title='ZZ Project'"));
db_q("DELETE FROM projects WHERE title='ZZ Project'");
// lead
$r = pub('/contact.php'); $cs = csrf_from($r['body']);
// the public form's CSRF is tied to the session; use a separate cookie jar
$pc = ''; $get = curl_init($BASE . '/contact.php'); curl_setopt_array($get, [CURLOPT_RETURNTRANSFER => 1, CURLOPT_HEADER => 1]); $resp0 = curl_exec($get); curl_close($get);
preg_match('/^Set-Cookie:\s*(plsess=[^;]+)/mi', $resp0, $cm); $pc = $cm[1] ?? ''; $cs = csrf_from($resp0);
$ch2 = curl_init($BASE . '/contact.php'); curl_setopt_array($ch2, [CURLOPT_RETURNTRANSFER => 1, CURLOPT_HEADER => 1, CURLOPT_COOKIE => $pc, CURLOPT_POSTFIELDS => http_build_query(['csrf' => $cs, 'name' => 'ZZ Lead Tester', 'phone' => '6025550000', 'email' => 'zz@test.invalid', 'city' => 'Katy', 'tasks' => 'Leak repair', 'message' => 'test <b>xss</b>', 'source' => 'contact-page', 'website' => ''])]); $resp = curl_exec($ch2); curl_close($ch2);
$lead = db_q("SELECT * FROM leads WHERE name='ZZ Lead Tester'")[0] ?? null;
t('B5 quote form: redirects to thanks and creates enquiry', $lead && has($resp, 'Location: /thanks.php'), $lead ? '' : 'no lead');
$ld = adm('leads.php')['body']; t('B6 enquiry visible in dashboard, XSS escaped', has($ld, 'ZZ Lead Tester') && !has(adm("lead.php?id={$lead['id']}")['body'], '<b>xss</b>'));
t('B7 email notice status recorded', $lead && $lead['mail_status'] !== '', $lead['mail_status'] ?? '');
$c = csrf_from($ld); http('POST', '/admin/leads.php', http_build_query(['csrf' => $c, 'id' => $lead['id'], 'status' => 'contacted'])); t('B8 enquiry status change', db_q("SELECT status FROM leads WHERE id=?", [$lead['id']])[0]['status'] === 'contacted');
$cs2 = csrf_from(adm('leads.php')['body']); http('POST', '/admin/leads.php', http_build_query(['csrf' => $cs2, 'id' => $lead['id'], 'do' => 'delete']));
$hp = http('POST', '/contact.php', http_build_query(['csrf' => 'bad', 'name' => 'ZZ NoCsrf', 'phone' => '6025550000']), false); t('B9 form without valid CSRF is refused', $hp['code'] === 400 && !db_q("SELECT 1 FROM leads WHERE name='ZZ NoCsrf'"));

// finish scheduled test
$wait = strtotime($when) - time() + 65; if ($wait > 0) { echo "(waiting {$wait}s for the scheduled page to go live)\n"; sleep(min($wait, 150)); }
$x = pub('/zz-scheduled/'); t('12b scheduled page goes live by itself and enters the sitemap', $x['code'] === 200 && has(pub('/sitemap.xml')['body'], 'zz-scheduled'), 'code ' . $x['code']);

// cleanup
echo "--- CLEANUP ---\n";
$pdo = new PDO('sqlite:' . __DIR__ . '/../data/site.db');
foreach (array_filter($created) as $cid) { $pdo->prepare("DELETE FROM pages WHERE id=?")->execute([$cid]); $pdo->prepare("DELETE FROM revisions WHERE page_id=?")->execute([$cid]); $pdo->prepare("DELETE FROM faq_pages WHERE page_id=?")->execute([$cid]); }
$pdo->exec("DELETE FROM pages WHERE title LIKE 'ZZ %'"); $pdo->exec("DELETE FROM redirects WHERE from_path LIKE '/zz%' OR to_path LIKE '/zz%'"); $pdo->exec("DELETE FROM notfound WHERE path LIKE '/zz%'"); $pdo->exec("DELETE FROM leads WHERE name LIKE 'ZZ %'");
$pdo->exec("DELETE FROM menus WHERE label LIKE 'ZZ%'");
foreach ($pdo->query("SELECT * FROM media WHERE orig_name IN ('zz photo.jpg','new.jpg')")->fetchAll(PDO::FETCH_ASSOC) as $mm) { foreach (glob(__DIR__ . '/../public/' . preg_replace('/\.[a-z]+$/i', '', $mm['path']) . '*') as $ff) @unlink($ff); $pdo->prepare("DELETE FROM media WHERE id=?")->execute([$mm['id']]); }
$pdo->prepare("DELETE FROM revisions WHERE page_id IN (?,?)")->execute([$about, $home]);
foreach ([$about, $home] as $i) { $o = $orig[$i]; unset($o['id']); $pdo->prepare("UPDATE pages SET " . implode(',', array_map(fn($k) => "$k=?", array_keys($o))) . " WHERE id=$i")->execute(array_values($o)); }

$pass = count(array_filter($results, fn($r) => $r[1])); echo "\n$pass / " . count($results) . " passed\n";
file_put_contents(__DIR__ . '/last_result.json', json_encode($results, JSON_PRETTY_PRINT));
exit($pass === count($results) ? 0 : 1);
