<?php
// Front controller helpers for the public site.
require_once __DIR__ . '/render.php';

function handle_lead_post(): void {
    check_csrf();
    if (!empty($_POST['website'])) { header('Location: /thanks.php'); exit; }
    $name = trim($_POST['name'] ?? ''); $phone = trim($_POST['phone'] ?? '');
    if ($name === '' || strlen(preg_replace('/\D/', '', $phone)) < 7) { header('Location: /contact.php?err=1'); exit; }
    $n = now(); $email = mb_substr(trim($_POST['email'] ?? ''), 0, 160); $city = mb_substr($_POST['city'] ?? '', 0, 60);
    $tasks = mb_substr($_POST['tasks'] ?? '', 0, 800); $msg = mb_substr(trim($_POST['message'] ?? ''), 0, 2000);
    db()->prepare("INSERT INTO leads(name,phone,email,city,tasks,message,source,origin,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?,?,?)")
        ->execute([mb_substr($name, 0, 120), mb_substr($phone, 0, 40), $email, $city, $tasks, $msg, 'form', mb_substr($_POST['source'] ?? 'contact', 0, 40), $n, $n]);
    $id = (int)db()->lastInsertId();
    $to = trim(c('notify_email')) ?: '';
    if ($to && filter_var($to, FILTER_VALIDATE_EMAIL)) {
        $body = "New enquiry\n\nName: $name\nPhone: $phone\nEmail: $email\nCity: $city\nJobs: $tasks\nNotes: $msg\n";
        $ok = @mail($to, 'New enquiry from ' . preg_replace('/[\r\n]/', ' ', $name), $body, 'From: ' . preg_replace('/[\r\n]/', '', c('email')));
        db()->prepare("UPDATE leads SET mail_status=? WHERE id=?")->execute([$ok ? 'sent' : 'failed', $id]);
    } else db()->prepare("UPDATE leads SET mail_status='no notify email set' WHERE id=?")->execute([$id]);
    header('Location: /thanks.php'); exit;
}

function render_404(string $path): void {
    http_response_code(404); header('X-Robots-Tag: noindex');
    $p = ['id' => 0, 'type' => 'page', 'template' => 'content', 'seo_title' => 'Page not found', 'seo_desc' => '', 'h1' => 'Page not found', 'title' => 'Not found', 'robots_index' => 0, 'robots_follow' => 0, 'placeholder' => 0, 'status' => 'published', 'publish_at' => null, 'canonical' => '', 'path' => '', 'parent_id' => null, 'og_title' => '', 'og_desc' => '', 'og_image' => '', 'tw_title' => '', 'tw_desc' => '', 'tw_image' => '', 'custom_jsonld' => '', 'head_code' => '', 'locale' => 'en-US', 'image' => '', 'sections' => '[]'];
    page_head($p); ?>
<section class="relative min-h-[88svh] grid place-items-center text-center px-6 pt-32 overflow-hidden"><div class="absolute -top-24 right-0 w-[28rem] h-[28rem] rounded-full bg-aqua/25 blur-3xl"></div><div class="relative">
  <p class="lbl justify-center">404</p><h1 class="disp text-[clamp(2.8rem,7vw,5.6rem)] font-medium mt-6 leading-[1.02]">That page has <em>drained</em> away.</h1>
  <p class="mt-6 text-ink/65 max-w-md mx-auto">It may have moved. Try the home page or give us a call.</p>
  <div class="mt-10 flex flex-wrap gap-3 justify-center"><a href="/" class="btn">Back to home <span class="ar">&#8594;</span></a><a href="tel:<?= e(c('phone_raw')) ?>" class="btn btn-line dark">Call <?= e(c('phone')) ?></a></div>
</div></section>
<?php page_foot(); }

/** Serve a page found by its stored path. */
function serve_path(string $path): void {
    purge_trash();
    $path = norm_path($path);
    if ($path === '/') $path = '/index.php';
    $page = page_by_path($path);
    $preview = false;
    if ($page && !page_live($page)) {
        if (is_admin() && isset($_GET['preview'])) $preview = true; else $page = null;
    }
    if (!$page) {
        $r = redirect_lookup($path);
        if ($r) {
            db()->prepare("UPDATE redirects SET hits=hits+1 WHERE id=?")->execute([$r['id']]);
            if ((int)$r['code'] === 410) { http_response_code(410); header('X-Robots-Tag: noindex'); echo '<!DOCTYPE html><meta charset="utf-8"><meta name="robots" content="noindex"><title>Gone</title><p style="font:16px sans-serif;padding:3rem">This page has been removed.</p>'; exit; }
            $to = $r['to_path']; if (!preg_match('#^https?://#', $to)) $to = abs_url($to);
            header('Location: ' . $to, true, (int)$r['code']); exit;
        }
        log_404($path); render_404($path); return;
    }
    // per page redirect
    if (!$preview && trim($page['redirect_to']) !== '') { header('Location: ' . (preg_match('#^https?://#', $page['redirect_to']) ? $page['redirect_to'] : abs_url($page['redirect_to'])), true, 301); exit; }
    // trailing slash rule for folder style pages
    if (!$page['system'] && !str_ends_with($path, '/') && str_ends_with($page['path'], '/')) { header('Location: ' . $page['path'] . (isset($_SERVER['QUERY_STRING']) && $_SERVER['QUERY_STRING'] ? '?' . $_SERVER['QUERY_STRING'] : ''), true, 301); exit; }
    if ($preview) header('X-Robots-Tag: noindex, nofollow');
    if ($page['template'] === 'contact' && $_SERVER['REQUEST_METHOD'] === 'POST') handle_lead_post();
    header('Content-Type: text/html; charset=utf-8');
    render_page($page, $preview);
}
function serve_system(string $file): void { serve_path('/' . $file); }
