<?php require __DIR__ . '/_a.php';
if (a_post()) {
    $do = $_POST['do'] ?? '';
    if ($do === 'general') {
        foreach (['title_suffix', 'default_desc', 'default_og', 'gsc_verify', 'bing_verify', 'site_url'] as $k) set_setting($k, trim($_POST[$k] ?? ''));
        $u = trim($_POST['site_url'] ?? ''); if ($u && !preg_match('#^https?://[^/\s]+$#', $u)) { set_setting('site_url', ''); a_flash('err', 'Site address must look like https://example.com with no path. It was cleared.'); }
        log_act('seo_general'); a_flash('ok', 'Saved.');
    } elseif ($do === 'robots') {
        $x = trim($_POST['robots_extra'] ?? ''); set_setting('robots_extra', $x); log_act('seo_robots', 'edit'); a_flash('ok', 'robots.txt updated. Protected lines cannot be removed.');
    } elseif ($do === 'discourage') {
        set_setting('discourage', !empty($_POST['discourage']) ? '1' : '0'); log_act('seo_discourage', !empty($_POST['discourage']) ? 'ON' : 'OFF');
        a_flash(!empty($_POST['discourage']) ? 'warn' : 'ok', !empty($_POST['discourage']) ? 'Search engines are now discouraged. The site is hidden from Google.' : 'Search engines are allowed again.');
    }
    a_redirect('seo_tools.php');
}
$sm = sitemap_pages(); $all = db()->query("SELECT * FROM pages WHERE status!='trash'")->fetchAll();
$links = []; foreach ($all as $p) foreach (link_problems($p) as $lp) $links[] = [$p, $lp];
$orph = array_filter($all, fn($p) => page_live($p) && $p['template'] !== 'home' && !$p['system'] && !is_linked($p));
$imgs = db()->query("SELECT * FROM media WHERE decorative=0 AND TRIM(alt)=''")->fetchAll();
$broken = array_filter(db()->query("SELECT path FROM media")->fetchAll(PDO::FETCH_COLUMN), fn($p) => !pub_file($p));
a_head('SEO tools', 'SEO tools'); ?>
<div class="top"><h1>SEO tools</h1></div>
<form method="post" class="card"><?= a_csrf() ?><input type="hidden" name="do" value="discourage"><h2>Discourage search engines</h2><p class="muted">Use on staging or before launch. It adds noindex to every page and blocks everything in robots.txt. A red bar shows across the dashboard while it is on.</p>
<label style="font-weight:500"><input type="checkbox" name="discourage" value="1" <?= c('discourage') === '1' ? 'checked' : '' ?>> Block search engines from the whole site</label> <button class="btn <?= c('discourage') === '1' ? 'r' : 'g' ?> s" style="margin-left:12px">Save</button></form>
<form method="post" class="card"><?= a_csrf() ?><input type="hidden" name="do" value="general"><h2>Defaults and verification</h2><div class="grid g2">
<label class="f">Title ending <small>Added after every SEO title. Leave empty for none, e.g. "| Bright Tide".</small><input type="text" name="title_suffix" value="<?= e(c('title_suffix')) ?>"></label>
<label class="f">Default share image <small>Used when a page has none. Path from Media.</small><input type="text" name="default_og" value="<?= e(c('default_og')) ?>"></label>
<label class="f" style="grid-column:1/-1">Default meta description <small>Used only when a page has none.</small><textarea name="default_desc" rows="2"><?= e(c('default_desc')) ?></textarea></label>
<label class="f">Google Search Console code <small>The content value from the verification meta tag.</small><input type="text" name="gsc_verify" value="<?= e(c('gsc_verify')) ?>"></label>
<label class="f">Bing Webmaster code<input type="text" name="bing_verify" value="<?= e(c('bing_verify')) ?>"></label>
<label class="f" style="grid-column:1/-1">Public site address <small>Set to your real domain at launch, e.g. https://plumbing.example.com. Used in canonicals, sitemap and schema. Empty means use the address the page was opened on.</small><input type="text" name="site_url" value="<?= e(c('site_url')) ?>" placeholder="https://"></label></div><button class="btn b">Save</button></form>
<div class="grid g2"><form method="post" class="card"><?= a_csrf() ?><input type="hidden" name="do" value="robots"><h2>robots.txt</h2><p class="muted sm">These lines are always present and cannot be removed:</p><pre style="background:#f4f2ee;padding:10px;border-radius:10px;font-size:13px">User-agent: *
Allow: /
<?= e(implode("\n", ROBOTS_PROTECTED)) ?>

Sitemap: <?= e(abs_url('/sitemap.xml')) ?></pre>
<label class="f">Extra lines <small>One per line, e.g. Disallow: /private/</small><textarea name="robots_extra" rows="4" style="font-family:monospace"><?= e(c('robots_extra')) ?></textarea></label><button class="btn b">Save</button> <a class="btn g" href="/robots.txt" target="_blank">View live file</a></form>
<div class="card"><h2>Sitemap</h2><p><b><?= count($sm) ?></b> pages are in <a href="/sitemap.xml" target="_blank">sitemap.xml</a>. It updates by itself when you publish, unpublish, change noindex or change an address.</p>
<ul class="sm" style="margin-left:16px"><?php foreach ($sm as $p): ?><li><?= e(canon_path($p)) ?></li><?php endforeach; ?></ul><p class="muted sm">Submit it in Google Search Console once the real domain is live.</p></div></div>
<div class="card tw"><h2>Link and image report</h2>
<p><b><?= count($links) ?></b> link problems &middot; <b><?= count($orph) ?></b> orphan pages &middot; <b><?= count($imgs) ?></b> images without alt text &middot; <b><?= count($broken) ?></b> broken image files</p>
<table><?php foreach ($links as [$p, $lp]): ?><tr><td><a href="page_edit.php?id=<?= $p['id'] ?>"><?= e($p['title']) ?></a></td><td><?= e($lp[1]) ?></td></tr><?php endforeach; foreach ($orph as $p): ?><tr><td><a href="page_edit.php?id=<?= $p['id'] ?>"><?= e($p['title']) ?></a></td><td>Orphan: nothing links here.</td></tr><?php endforeach; foreach ($broken as $b): ?><tr><td>Media</td><td>Missing file: <?= e($b) ?></td></tr><?php endforeach; ?></table></div>
<?php a_foot();
