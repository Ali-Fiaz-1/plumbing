<?php
// Content model: pages, paths, redirects, rich text, media, menus, FAQs.
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/sections.php';

const RESERVED_SLUGS = ['admin', 'assets', 'img', 'uploads', 'api', 'services', 'areas', 'sitemap', 'robots', 'index', 'contact', 'about', 'thanks', 'preview', 'static', 'wp-admin', 'cart', 'checkout', 'account'];

// ---------- urls ----------
function site_url(): string {
    $u = rtrim(trim(c('site_url')), '/');
    if ($u) return $u;
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
}
function abs_url(string $p): string { if (preg_match('#^https?://#', $p)) return $p; return site_url() . '/' . ltrim($p, '/'); }
function norm_path(string $p): string { $p = parse_url($p, PHP_URL_PATH) ?: '/'; return '/' . ltrim($p, '/'); }
function page_get(int $id): ?array { $q = db()->prepare("SELECT * FROM pages WHERE id=?"); $q->execute([$id]); return $q->fetch() ?: null; }
function page_by_path(string $path): ?array {
    $path = norm_path($path);
    $q = db()->prepare("SELECT * FROM pages WHERE path=? AND status!='trash'");
    foreach ([$path, ltrim($path, '/'), rtrim($path, '/') . '/'] as $c) { $q->execute([$c]); if ($r = $q->fetch()) return $r; }
    return null;
}
function page_url(array $p): string { return '/' . ltrim($p['path'], '/'); }
/** Public address: home is the bare domain, system pages keep their file names. */
function page_href(array $p): string { return $p['template'] === 'home' ? '/' : page_url($p); }
function canon_path(array $p): string { return page_href($p); }
function page_live(array $p): bool {
    if ($p['status'] === 'published') return true;
    return $p['status'] === 'scheduled' && $p['publish_at'] && $p['publish_at'] <= now();
}
function url_for_id(?int $id): string { if (!$id) return '#'; $p = page_get($id); return $p && page_live($p) ? page_href($p) : '#'; }

// ---------- text helpers ----------
function em(string $s): string { return preg_replace('/\*(.+?)\*/s', '<em>$1</em>', e($s)); }
/** Placeholders the owner can use in any text: {city} {state} {brand} {phone}. Filled in when a page is shown, never stored. */
function tok(string $s): string { if ($s === "" || !str_contains($s, "{")) return $s; return strtr($s, ["{city}" => c("city"), "{state}" => c("state"), "{brand}" => c("brand"), "{phone}" => c("phone"), "{areas}" => (string)count(areas_list()), "{jobs}" => (string)count(services_default())]); }
function tok_deep($v) { if (is_string($v)) return tok($v); if (is_array($v)) foreach ($v as $k => $x) $v[$k] = tok_deep($x); return $v; }
function plain_em(string $s): string { return str_replace('*', '', $s); }
function paragraphs(string $s): array { return array_values(array_filter(array_map('trim', preg_split('/\R\s*\R/', trim($s))))); }

const ALLOWED_TAGS = ['p', 'br', 'h2', 'h3', 'h4', 'h5', 'h6', 'strong', 'b', 'em', 'i', 'ul', 'ol', 'li', 'blockquote', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'a', 'img', 'hr'];
function safe_href(string $h): bool { return (bool)preg_match('#^(https?://|mailto:|tel:|page:\d+|/|\#)#i', trim($h)); }
function sanitize_html(string $html): string {
    $html = trim($html); if ($html === '') return '';
    $d = new DOMDocument(); libxml_use_internal_errors(true);
    $d->loadHTML('<?xml encoding="UTF-8"><div id="__r">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD); libxml_clear_errors();
    $root = $d->getElementById('__r'); if (!$root) return '';
    $clean = function (DOMNode $n) use (&$clean) {
        foreach (iterator_to_array($n->childNodes) as $ch) {
            if ($ch->nodeType === XML_ELEMENT_NODE) {
                $tag = strtolower($ch->nodeName);
                if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'svg', 'math', 'link', 'meta', 'button', 'textarea', 'select'])) { $n->removeChild($ch); continue; }
                if (!in_array($tag, ALLOWED_TAGS)) { $clean($ch); while ($ch->firstChild) $n->insertBefore($ch->firstChild, $ch); $n->removeChild($ch); continue; }
                foreach (iterator_to_array($ch->attributes) as $a) {
                    $an = strtolower($a->name); $ok = false;
                    if ($tag === 'a' && in_array($an, ['href', 'target', 'rel', 'title'])) $ok = true;
                    if ($tag === 'img' && in_array($an, ['src', 'alt', 'width', 'height'])) $ok = true;
                    if (in_array($tag, ['td', 'th']) && in_array($an, ['colspan', 'rowspan'])) $ok = true;
                    if (!$ok) $ch->removeAttribute($a->name);
                }
                if ($tag === 'a') {
                    if (!safe_href($ch->getAttribute('href'))) $ch->removeAttribute('href');
                    $rel = preg_split('/\s+/', strtolower($ch->getAttribute('rel')), -1, PREG_SPLIT_NO_EMPTY);
                    if ($ch->getAttribute('target') === '_blank') $rel[] = 'noopener'; elseif ($ch->hasAttribute('target')) $ch->removeAttribute('target');
                    $rel = array_unique(array_intersect($rel, ['nofollow', 'sponsored', 'noopener', 'noreferrer', 'ugc']));
                    if ($rel) $ch->setAttribute('rel', implode(' ', $rel)); else $ch->removeAttribute('rel');
                }
                if ($tag === 'img' && !preg_match('#^(https?://|/)#', $ch->getAttribute('src'))) { $n->removeChild($ch); continue; }
                $clean($ch);
            } elseif ($ch->nodeType === XML_COMMENT_NODE) $n->removeChild($ch);
        }
    };
    $clean($root);
    $out = ''; foreach ($root->childNodes as $ch) $out .= $d->saveHTML($ch);
    return trim($out);
}
function render_rich(string $html): string {
    return preg_replace_callback('/href="page:(\d+)"/', fn($m) => 'href="' . e(url_for_id((int)$m[1])) . '"', $html);
}

// ---------- media ----------
function media_get(string $path): ?array {
    static $cache = [];
    $path = ltrim($path, '/');
    if (!array_key_exists($path, $cache)) { $q = db()->prepare("SELECT * FROM media WHERE path=?"); $q->execute([$path]); $cache[$path] = $q->fetch() ?: null; }
    return $cache[$path];
}
function pub_file(string $rel): bool { return is_file(__DIR__ . '/../public/' . $rel); }
/** Picture tag with alt text from the media library, WebP sources and width/height. */
function img(string $path, string $class = '', array $o = []): string {
    $path = ltrim($path, '/'); $m = media_get($path);
    $alt = $o['alt'] ?? ($m ? ($m['decorative'] ? '' : $m['alt']) : '');
    $w = (int)($m['w'] ?? 0); $h = (int)($m['h'] ?? 0);
    $base = preg_replace('/\.(jpe?g|png|gif|webp)$/i', '', $path); $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    $attrs = ' src="/' . e($path) . '" alt="' . e($alt) . '"' . ($w ? " width=\"$w\" height=\"$h\"" : '') . ($class ? ' class="' . e($class) . '"' : '') . (empty($o['eager']) ? ' loading="lazy" decoding="async"' : ' fetchpriority="high"') . ($o['attr'] ?? '');
    $imgTag = '<img' . $attrs . '>';
    if ($ext !== 'gif' && $ext !== 'webp' && $w && pub_file("$base.webp")) {
        $ss = [];
        foreach ([480, 960] as $s) if ($w > $s && pub_file("$base-$s.webp")) $ss[] = "/$base-$s.webp {$s}w";
        $ss[] = "/$base.webp {$w}w";
        return '<picture><source type="image/webp" srcset="' . implode(', ', $ss) . '" sizes="' . e($o['sizes'] ?? '100vw') . '">' . $imgTag . '</picture>';
    }
    return $imgTag;
}
function media_make_variants(string $rel): void {
    $abs = __DIR__ . '/../public/' . $rel; if (!is_file($abs)) return;
    $info = @getimagesize($abs); if (!$info) return;
    $type = $info[2];
    $src = match ($type) { IMAGETYPE_JPEG => @imagecreatefromjpeg($abs), IMAGETYPE_PNG => @imagecreatefrompng($abs), IMAGETYPE_WEBP => @imagecreatefromwebp($abs), default => null };
    if (!$src) return;
    $base = preg_replace('/\.(jpe?g|png|gif|webp)$/i', '', $abs); $ext = strtolower(pathinfo($abs, PATHINFO_EXTENSION)); $w = $info[0]; $h = $info[1];
    imagepalettetotruecolor($src); imagealphablending($src, true); imagesavealpha($src, true);
    if ($type !== IMAGETYPE_WEBP) imagewebp($src, "$base.webp", 80);
    foreach ([480, 960] as $s) {
        if ($w <= $s) continue;
        $im = imagescale($src, $s, (int)round($h * $s / $w)); if (!$im) continue;
        imagealphablending($im, true); imagesavealpha($im, true);
        if ($type === IMAGETYPE_PNG) imagepng($im, "$base-$s.$ext", 7); elseif ($type === IMAGETYPE_WEBP) imagewebp($im, "$base-$s.webp", 78); else imagejpeg($im, "$base-$s.$ext", 82);
        imagewebp($im, "$base-$s.webp", 78); imagedestroy($im);
    }
    imagedestroy($src);
}
function media_delete_files(string $rel): void {
    if (!str_starts_with($rel, 'uploads/')) return;
    $base = preg_replace('/\.(jpe?g|png|gif|webp)$/i', '', __DIR__ . '/../public/' . $rel);
    foreach (glob($base . '*') as $f) @unlink($f);
}
function media_upload(array $f, ?int $replace = null): array {
    if (($f['error'] ?? 4) !== UPLOAD_ERR_OK) return [false, 'Upload failed (code ' . ($f['error'] ?? '?') . ').', 0];
    if ($f['size'] > 8 * 1024 * 1024) return [false, 'File is larger than 8 MB.', 0];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $map = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    if (!isset($map[$mime])) return [false, 'Only JPG, PNG, GIF or WebP images are allowed.', 0];
    $info = @getimagesize($f['tmp_name']); if (!$info || $info[0] < 1) return [false, 'That file is not a valid image.', 0];
    if ($info[0] > 8000 || $info[1] > 8000) return [false, 'Image is too large in pixels (max 8000).', 0];
    $ext = $map[$mime]; $orig = basename($f['name']);
    if ($replace) {
        $q = db()->prepare("SELECT * FROM media WHERE id=?"); $q->execute([$replace]); $m = $q->fetch();
        if (!$m) return [false, 'Image to replace not found.', 0];
        $oldRel = $m['path']; $name = preg_replace('/\.[a-z]+$/i', '', basename($oldRel)); $rel = dirname($oldRel) . "/$name.$ext";
        media_delete_files($oldRel);
    } else {
        $name = slugify(preg_replace('/\.[^.]+$/', '', $orig)) . '-' . bin2hex(random_bytes(3)); $rel = 'uploads/' . date('Y/m') . "/$name.$ext";
    }
    $abs = __DIR__ . '/../public/' . $rel; if (!is_dir(dirname($abs))) mkdir(dirname($abs), 0755, true);
    if (!move_uploaded_file($f['tmp_name'], $abs) && !@rename($f['tmp_name'], $abs)) return [false, 'Could not save the file.', 0];
    @chmod($abs, 0644); media_make_variants($rel); $sz = getimagesize($abs);
    if ($replace) {
        db()->prepare("UPDATE media SET path=?,orig_name=?,w=?,h=?,bytes=?,mime=? WHERE id=?")->execute([$rel, $orig, $sz[0], $sz[1], filesize($abs), $mime, $replace]);
        if ($rel !== $oldRel) media_rewrite_refs($oldRel, $rel);
        return [true, 'Image replaced. The alt text was kept.', $replace];
    }
    db()->prepare("INSERT INTO media(path,orig_name,alt,w,h,bytes,mime,created_at) VALUES(?,?,?,?,?,?,?,?)")->execute([$rel, $orig, '', $sz[0], $sz[1], filesize($abs), $mime, now()]);
    return [true, 'Uploaded. Please add alt text.', (int)db()->lastInsertId()];
}
function media_rewrite_refs(string $old, string $new): void {
    foreach (db()->query("SELECT id,sections,image,og_image,tw_image FROM pages")->fetchAll() as $r) {
        $u = []; foreach (['sections', 'image', 'og_image', 'tw_image'] as $k) if (str_contains((string)$r[$k], $old)) $u[$k] = str_replace($old, $new, $r[$k]);
        if ($u) db()->prepare("UPDATE pages SET " . implode(',', array_map(fn($k) => "$k=?", array_keys($u))) . " WHERE id=?")->execute([...array_values($u), $r['id']]);
    }
    db()->prepare("UPDATE projects SET image=? WHERE image=?")->execute([$new, $old]);
}
function media_usage(string $path): array {
    $out = []; $like = '%' . $path . '%';
    $q = db()->prepare("SELECT id,title FROM pages WHERE status!='trash' AND (sections LIKE ? OR image=? OR og_image=? OR tw_image=?)"); $q->execute([$like, $path, $path, $path]);
    foreach ($q as $r) $out[] = ['Page', $r['title'], "page_edit.php?id={$r['id']}"];
    $q = db()->prepare("SELECT id,title FROM projects WHERE image=?"); $q->execute([$path]);
    foreach ($q as $r) $out[] = ['Project', $r['title'], 'projects.php'];
    foreach (['logo', 'favicon', 'default_og'] as $k) if (c($k) === $path) $out[] = ['Setting', $k, 'settings.php'];
    return $out;
}

// ---------- menus, services, faqs, blocks ----------
function menu_items(string $loc): array {
    $out = []; $q = db()->prepare("SELECT * FROM menus WHERE location=? ORDER BY sort,id"); $q->execute([$loc]);
    foreach ($q->fetchAll() as $m) {
        if ($m['page_id']) { $p = page_get((int)$m['page_id']); if (!$p || !page_live($p)) continue; $m['href'] = page_href($p); }
        else $m['href'] = $m['url'] ? (preg_match('#^(https?:|mailto:|tel:|/|\#)#', $m['url']) ? $m['url'] : '/' . $m['url']) : '#';
        $out[] = $m;
    }
    return $out;
}
function services_all(bool $liveOnly = false): array {
    $rows = db()->query("SELECT * FROM pages WHERE type='service' AND status!='trash' AND listed=1 ORDER BY sort,id")->fetchAll();
    return $liveOnly ? array_values(array_filter($rows, 'page_live')) : $rows;
}
function service_titles(): array { return array_column(services_all(), 'title'); }
function faqs_for_page(int $pid): array {
    $q = db()->prepare("SELECT f.* FROM faqs f JOIN faq_pages fp ON fp.faq_id=f.id WHERE fp.page_id=? AND f.visible=1 ORDER BY f.sort,f.id"); $q->execute([$pid]); return $q->fetchAll();
}
function block_get(string $k): array {
    $q = db()->prepare("SELECT data FROM blocks WHERE k=?"); $q->execute([$k]); return json_decode((string)$q->fetchColumn(), true) ?: [];
}

// ---------- redirects ----------
function redirect_final(string $path, int $depth = 0): string {
    if ($depth > 10) return $path;
    $q = db()->prepare("SELECT to_path,code FROM redirects WHERE from_path=?"); $q->execute([$path]); $r = $q->fetch();
    if (!$r || (int)$r['code'] === 410 || !$r['to_path'] || preg_match('#^https?://#', $r['to_path'])) return $path;
    return redirect_final($r['to_path'], $depth + 1);
}
/** Create or update a redirect. Refuses loops, flattens chains. Returns an error string or ''. */
function add_redirect(string $from, ?string $to, int $code = 301, bool $auto = false, ?int $src = null): string {
    $from = norm_path($from);
    if (!in_array($code, [301, 302, 410], true)) return 'Code must be 301, 302 or 410.';
    if ($code === 410) $to = '';
    else {
        $to = trim((string)$to); if ($to === '') return 'Please give a destination.';
        if (!preg_match('#^https?://#', $to)) {
            $to = norm_path($to);
            if ($to === $from || redirect_final($to) === $from) return 'That would create a redirect loop.';
            $to = redirect_final($to);
        }
    }
    db()->prepare("INSERT INTO redirects(from_path,to_path,code,auto,source_page,created_at) VALUES(?,?,?,?,?,?) ON CONFLICT(from_path) DO UPDATE SET to_path=excluded.to_path,code=excluded.code,auto=excluded.auto,source_page=excluded.source_page")->execute([$from, $to, $code, $auto ? 1 : 0, $src, now()]);
    if ($code !== 410) db()->prepare("UPDATE redirects SET to_path=? WHERE to_path=? AND code!=410")->execute([$to, $from]);
    return '';
}
function redirect_lookup(string $path): ?array {
    $path = norm_path($path); $alt = str_ends_with($path, '/') ? rtrim($path, '/') : $path . '/';
    $q = db()->prepare("SELECT * FROM redirects WHERE from_path=? OR from_path=?"); $q->execute([$path, $alt]); return $q->fetch() ?: null;
}
function log_404(string $path): void {
    $path = substr(norm_path($path), 0, 300); $ref = substr($_SERVER['HTTP_REFERER'] ?? '', 0, 300);
    db()->prepare("INSERT INTO notfound(path,hits,last_at,referrer) VALUES(?,1,?,?) ON CONFLICT(path) DO UPDATE SET hits=hits+1,last_at=excluded.last_at,referrer=excluded.referrer")->execute([$path, now(), $ref]);
}

// ---------- pages ----------
function compute_path(array $p): string {
    if (!empty($p['system'])) return $p['path'];
    $slug = $p['slug'];
    if ($p['type'] === 'service') return "/services/$slug/";
    if ($p['type'] === 'area') return "/areas/$slug/";
    if (!empty($p['parent_id'])) { $par = page_get((int)$p['parent_id']); if ($par && !$par['system']) return rtrim($par['path'], '/') . "/$slug/"; }
    return "/$slug/";
}
function descendants(int $id): array {
    $out = []; $q = db()->prepare("SELECT * FROM pages WHERE parent_id=? AND status!='trash'"); $q->execute([$id]);
    foreach ($q->fetchAll() as $c) { $out[] = $c; $out = array_merge($out, descendants((int)$c['id'])); }
    return $out;
}
function page_snapshot(array $p): void {
    $d = $p; unset($d['id']);
    db()->prepare("INSERT INTO revisions(page_id,kind,data,at,user) VALUES(?,?,?,?,?)")->execute([$p['id'], 'save', json_encode($d, JSON_UNESCAPED_UNICODE), now(), $_SESSION['username'] ?? '']);
    db()->prepare("DELETE FROM revisions WHERE page_id=? AND id NOT IN (SELECT id FROM revisions WHERE page_id=? ORDER BY id DESC LIMIT 60)")->execute([$p['id'], $p['id']]);
}
function images_in_page(array $p): array {
    $out = []; if (!empty($p['image']) && $p['type'] === 'service') $out[] = ltrim($p['image'], '/');
    foreach (page_sections($p) as $s) {
        if (!$s['visible']) continue;
        foreach (section_types()[$s['type']]['fields'] as $f) if ($f['type'] === 'image' && !empty($s['data'][$f['k']])) $out[] = ltrim($s['data'][$f['k']], '/');
    }
    return array_values(array_unique($out));
}
function rich_images(array $p): array {
    $out = [];
    foreach (page_sections($p) as $s) foreach (section_types()[$s['type']]['fields'] as $f)
        if ($f['type'] === 'rich' && !empty($s['data'][$f['k']]) && preg_match_all('/<img\b[^>]*>/i', $s['data'][$f['k']], $m))
            foreach ($m[0] as $tag) { preg_match('/src="([^"]*)"/', $tag, $a); preg_match('/alt="([^"]*)"/', $tag, $b); $out[] = [$a[1] ?? '', $b[1] ?? '']; }
    return $out;
}
function publish_problems(array $p): array {
    $e = [];
    if (trim((string)$p['h1']) === '') $e[] = 'The H1 (main heading) is empty.';
    if (trim((string)$p['seo_title']) === '') $e[] = 'The SEO title is empty.';
    if (trim((string)$p['seo_desc']) === '') $e[] = 'The meta description is empty.';
    foreach (images_in_page($p) as $im) { $m = media_get($im); if ($m && !$m['decorative'] && trim($m['alt']) === '') $e[] = 'Image without alt text (or "decorative"): ' . $im; }
    foreach (rich_images($p) as [$src, $alt]) if (trim($alt) === '') $e[] = 'An image in the text has no alt text: ' . $src;
    if (trim((string)$p['custom_jsonld']) !== '' && json_decode($p['custom_jsonld']) === null) $e[] = 'The custom JSON-LD is not valid JSON.';
    return $e;
}
function inbound_links(int $id): array {
    $out = [];
    $q = db()->prepare("SELECT id,title FROM pages WHERE id!=? AND status!='trash' AND sections LIKE ?"); $q->execute([$id, '%page:' . $id . '"%']);
    foreach ($q as $r) $out[] = ['Page', $r['title'], "page_edit.php?id={$r['id']}"];
    $q = db()->prepare("SELECT label,location FROM menus WHERE page_id=?"); $q->execute([$id]);
    foreach ($q as $r) $out[] = ['Menu', $r['label'] . ' (' . $r['location'] . ')', 'menus.php'];
    return $out;
}
function build_sections_from_post(array $post): array {
    $types = section_types(); $res = [];
    foreach ((array)($post['sec'] ?? []) as $type => $s) {
        if (!isset($types[$type])) continue;
        $data = [];
        foreach ($types[$type]['fields'] as $f) {
            $raw = $s['d'][$f['k']] ?? null; if ($raw === null) continue;
            if ($f['type'] === 'rich') $data[$f['k']] = sanitize_html((string)$raw);
            elseif ($f['type'] === 'list') {
                $items = []; foreach ((array)$raw as $it) { $a = trim($it[0] ?? ''); $b = trim($it[1] ?? ''); if ($a !== '' || $b !== '') $items[] = [$a, $b]; }
                $data[$f['k']] = $items;
            } elseif ($f['type'] === 'image') $data[$f['k']] = ltrim(trim((string)$raw), '/');
            else $data[$f['k']] = trim((string)$raw);
        }
        $res[] = ['type' => $type, 'visible' => !empty($types[$type]['fixed']) ? true : !empty($s['visible']), 'data' => $data];
    }
    return $res;
}

/** Save the editor form. Returns [errors, warnings, id]. */
function save_page(?int $id, array $in, string $action): array {
    $err = []; $warn = [];
    $cur = $id ? page_get($id) : null;
    if ($id && !$cur) return [['Page not found.'], [], 0];
    $sys = !empty($cur['system']);
    $type = $cur['type'] ?? ($in['type'] ?? 'page'); if (!in_array($type, ['page', 'service', 'area'])) $type = 'page';
    $template = $cur['template'] ?? ($type === 'service' ? 'service' : (($in['template'] ?? '') === 'hub' ? 'hub' : 'content'));
    $f = fn($k) => trim((string)($in[$k] ?? ''));
    $row = $cur ?: ['id' => null, 'type' => $type, 'template' => $template, 'system' => 0, 'path' => '', 'status' => 'draft', 'created_at' => now(), 'sort' => 0, 'listed' => 1, 'publish_at' => null, 'published_at' => null, 'parent_id' => null, 'slug' => ''];
    $row['title'] = $f('title'); $row['h1'] = $f('h1'); if ($row['title'] === '') $row['title'] = $row['h1'];
    if ($row['title'] === '') $err[] = 'Please give the page a title.';
    foreach (['seo_title', 'seo_desc', 'canonical', 'focus_kw', 'og_title', 'og_desc', 'og_image', 'tw_title', 'tw_desc', 'tw_image', 'redirect_to', 'summary', 'image'] as $k) $row[$k] = $f($k);
    $row['custom_jsonld'] = trim((string)($in['custom_jsonld'] ?? '')); $row['head_code'] = trim((string)($in['head_code'] ?? ''));
    $row['robots_index'] = !empty($in['robots_index']) ? 1 : 0; $row['robots_follow'] = !empty($in['robots_follow']) ? 1 : 0; $row['in_sitemap'] = !empty($in['in_sitemap']) ? 1 : 0;
    $row['placeholder'] = !empty($in['placeholder']) ? 1 : 0; $row['listed'] = $type === 'service' ? (!empty($in['listed']) ? 1 : 0) : 1;
    if ($type === 'service' && isset($in['sort'])) $row['sort'] = (int)$in['sort'];
    if ($row['custom_jsonld'] !== '' && json_decode($row['custom_jsonld']) === null) $err[] = 'Custom JSON-LD is not valid JSON.';
    if ($row['canonical'] !== '' && !preg_match('#^https?://#', $row['canonical'])) $err[] = 'Canonical must be a full address starting with https://.';
    if ($row['redirect_to'] !== '' && !preg_match('#^(https?://|/)#', $row['redirect_to'])) $err[] = 'The per page redirect must start with / or https://.';
    $oldPath = $cur['path'] ?? null; $newPath = $row['path'];
    if (!$sys) {
        $slug = slugify($f('slug') !== '' ? $f('slug') : $row['title']); $row['slug'] = $slug;
        if ($type === 'area') { $hub = db()->query("SELECT id FROM pages WHERE slug='areas' AND system=0 AND type='page'")->fetchColumn(); $row['parent_id'] = $hub ?: null; }
        elseif ($type === 'service') $row['parent_id'] = 2;
        else $row['parent_id'] = $f('parent_id') !== '' ? (int)$in['parent_id'] : null;
        if ($id && $row['parent_id'] == $id) $err[] = 'A page cannot be its own parent.';
        if ($id && $row['parent_id'] && in_array((int)$row['parent_id'], array_column(descendants($id), 'id'))) $err[] = 'The parent cannot be one of this page\'s own children.';
        if ($type === 'page' && !$row['parent_id'] && in_array($slug, RESERVED_SLUGS) && !($cur && $cur['slug'] === $slug)) $err[] = "The address \"$slug\" is reserved. Please choose another.";
        $newPath = compute_path($row);
        $q = db()->prepare("SELECT id FROM pages WHERE path=? AND id!=? AND status!='trash'"); $q->execute([$newPath, (int)$id]); if ($q->fetch()) $err[] = "Another page already uses the address $newPath.";
    }
    $row['path'] = $newPath;
    $row['sections'] = json_encode(build_sections_from_post($in), JSON_UNESCAPED_UNICODE);
    $status = $cur['status'] ?? 'draft';
    if ($action === 'publish') $status = 'published';
    elseif ($action === 'draft') $status = $sys ? $status : 'draft';
    elseif ($action === 'schedule') {
        $ts = strtotime($f('publish_at'));
        if (!$ts) $err[] = 'Please choose a date and time to schedule.'; elseif ($ts <= time()) $err[] = 'The scheduled time is in the past.';
        else { $status = 'scheduled'; $row['publish_at'] = date('Y-m-d H:i:s', $ts); }
    }
    if ($sys && $status !== 'published') $status = 'published';
    $row['status'] = $status;
    if (in_array($status, ['published', 'scheduled'])) {
        if ($row['placeholder']) $warn[] = 'This page is marked as a placeholder, so it is hidden from search engines (noindex) until you untick that.';
        $err = array_merge($err, publish_problems($row));
    }
    if ($err) return [$err, $warn, (int)$id];
    $row['updated_at'] = now(); if ($status === 'published' && empty($row['published_at'])) $row['published_at'] = now();
    $cols = ['type', 'template', 'system', 'slug', 'parent_id', 'path', 'title', 'h1', 'status', 'publish_at', 'placeholder', 'sort', 'listed', 'seo_title', 'seo_desc', 'canonical', 'robots_index', 'robots_follow', 'in_sitemap', 'focus_kw', 'og_title', 'og_desc', 'og_image', 'tw_title', 'tw_desc', 'tw_image', 'custom_jsonld', 'head_code', 'redirect_to', 'summary', 'image', 'sections', 'created_at', 'updated_at', 'published_at'];
    $vals = array_map(fn($k) => $row[$k] ?? null, $cols);
    if ($id) { page_snapshot($cur); db()->prepare("UPDATE pages SET " . implode(',', array_map(fn($k) => "$k=?", $cols)) . " WHERE id=?")->execute([...$vals, $id]); }
    else { db()->prepare("INSERT INTO pages(" . implode(',', $cols) . ") VALUES(" . implode(',', array_fill(0, count($cols), '?')) . ")")->execute($vals); $id = (int)db()->lastInsertId(); }
    if ($oldPath && $oldPath !== $newPath) {
        if (in_array($cur['status'], ['published', 'scheduled'])) {
            $r = add_redirect($oldPath, $newPath, 301, true, $id); if ($r) $warn[] = "Could not redirect the old address: $r";
        }
        foreach (descendants($id) as $k) {
            $np = compute_path(page_get((int)$k['id']));
            if ($np !== $k['path']) { db()->prepare("UPDATE pages SET path=? WHERE id=?")->execute([$np, $k['id']]); if (in_array($k['status'], ['published', 'scheduled'])) add_redirect($k['path'], $np, 301, true, (int)$k['id']); }
        }
        $warn[] = "The address changed from $oldPath to $newPath. A 301 redirect was added.";
    }
    db()->prepare("DELETE FROM redirects WHERE from_path=?")->execute([$newPath]);
    if (isset($in['faq_ids'])) {
        db()->prepare("DELETE FROM faq_pages WHERE page_id=?")->execute([$id]);
        $ins = db()->prepare("INSERT OR IGNORE INTO faq_pages(faq_id,page_id) VALUES(?,?)");
        foreach ((array)$in['faq_ids'] as $fid) if ((int)$fid > 0) $ins->execute([(int)$fid, $id]);
    }
    log_act($cur ? 'page_save' : 'page_create', "#$id {$row['title']} ($status)");
    return [[], $warn, $id];
}
function trash_page(int $id, string $mode, ?string $to): string {
    $p = page_get($id); if (!$p) return 'Page not found.'; if ($p['system']) return 'System pages cannot be deleted.';
    if (descendants($id)) return 'This page has child pages. Move or delete them first.';
    if (in_array($p['status'], ['published', 'scheduled'])) {
        if ($mode === 'gone') $e = add_redirect($p['path'], null, 410, true, $id);
        elseif ($mode === 'redirect' && $to) $e = add_redirect($p['path'], $to, 301, true, $id);
        else return 'A live page needs a redirect target or a 410 (gone) before it can be deleted.';
        if ($e) return $e;
    }
    db()->prepare("UPDATE pages SET status='trash', trashed_at=?, updated_at=? WHERE id=?")->execute([now(), now(), $id]);
    db()->prepare("DELETE FROM menus WHERE page_id=?")->execute([$id]);
    log_act('page_trash', "#$id {$p['title']}");
    return '';
}
function restore_page(int $id): void {
    $p = page_get($id); if (!$p) return;
    db()->prepare("UPDATE pages SET status='draft', trashed_at=NULL, updated_at=? WHERE id=?")->execute([now(), $id]);
    db()->prepare("DELETE FROM redirects WHERE source_page=? AND from_path=?")->execute([$id, $p['path']]);
    log_act('page_restore', "#$id {$p['title']}");
}
function purge_trash(): void {
    db()->prepare("DELETE FROM pages WHERE status='trash' AND trashed_at<?")->execute([date('Y-m-d H:i:s', strtotime('-30 days'))]);
}
