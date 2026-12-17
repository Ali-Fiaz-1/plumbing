<?php
require __DIR__ . '/../../inc/seo.php';
require_once __DIR__ . '/../../inc/suggest.php';
header('X-Robots-Tag: noindex, nofollow, noarchive');
header('Cache-Control: no-store');
if (empty($NO_AUTH)) require_admin();

function a_flash(string $kind, $msg): void { $_SESSION['flash'][] = [$kind, (array)$msg]; }
function a_redirect(string $to): void { header('Location: ' . $to); exit; }
function a_csrf(): string { return '<input type="hidden" name="csrf" value="' . e(csrf()) . '">'; }
function a_post(): bool { if ($_SERVER['REQUEST_METHOD'] !== 'POST') return false; check_csrf(); return true; }

function a_head(string $title, string $active = ''): void {
    $new = (int)db()->query("SELECT COUNT(*) FROM leads WHERE status='new'")->fetchColumn();
    $drafts = (int)db()->query("SELECT COUNT(*) FROM pages WHERE status='draft' AND placeholder=0 AND type!='area'")->fetchColumn();
    $sug = suggestion_count();
    $nav = [
        ['Overview', 'index.php', ''], ['Pages', 'pages.php', $drafts ?: ''], ['Services', 'pages.php?type=service', ''], ['Area pages', 'pages.php?type=area', ''],
        ['Projects', 'projects.php', ''], ['FAQs', 'faqs.php', ''], ['Media', 'media.php', ''], ['Blocks', 'blocks.php', ''], ['Menus', 'menus.php', ''],
        ['Enquiries', 'leads.php', $new ?: ''],
        ['grp', 'SEO'], ['Redirects and 404s', 'redirects.php', ''], ['SEO tools', 'seo_tools.php', ''], ['Suggestions', 'suggestions.php', $sug ?: ''],
        ['grp', 'Site'], ['Settings', 'settings.php', ''], ['Activity', 'activity.php', ''], ['Backup', 'backup.php', ''],
    ];
    ?><!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title><?= e($title) ?> | Admin</title><link rel="stylesheet" href="../assets/admin.css"></head><body>
<?php if (c('discourage') === '1'): ?><div class="warnbar"><b>Search engines are blocked.</b> The site tells Google not to index anything. Turn this off in SEO tools before launch.</div><?php endif; ?>
<div class="shell"><aside class="side" id="side"><div class="brand"><?= e(c('brand')) ?><small>Site dashboard</small></div>
<?php foreach ($nav as $n): if ($n[0] === 'grp') { echo '<div class="grp">' . e($n[1]) . '</div>'; continue; }
  $on = ($active === $n[0]) ? 'on' : ''; ?><a class="<?= $on ?>" href="<?= e($n[1]) ?>"><span><?= e($n[0]) ?></span><?php if ($n[2] !== ''): ?><span class="badge"><?= e($n[2]) ?></span><?php endif; ?></a><?php endforeach; ?>
<div class="grp">Account</div><a href="/" target="_blank" rel="noopener"><span>View site</span></a><a href="logout.php"><span>Sign out</span></a></aside>
<main class="main"><button class="btn g s menu-toggle" onclick="document.getElementById('side').classList.toggle('open')" aria-label="Menu" style="margin-bottom:12px">Menu</button>
<?php foreach ($_SESSION['flash'] ?? [] as [$k, $m]): ?><div class="flash <?= e($k) ?>"><?php if (count($m) === 1) echo e($m[0]); else { echo '<ul>'; foreach ($m as $x) echo '<li>' . e($x) . '</li>'; echo '</ul>'; } ?></div><?php endforeach; unset($_SESSION['flash']); ?>
<?php }
function a_foot(): void { echo '</main></div></body></html>'; }
