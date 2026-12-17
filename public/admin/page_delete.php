<?php require __DIR__ . '/_a.php';
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0); $p = page_get($id);
if (!$p || $p['system'] || $p['status'] === 'trash') { a_flash('err', 'That page cannot be deleted.'); a_redirect('pages.php'); }
$live = in_array($p['status'], ['published', 'scheduled']); $inb = inbound_links($id);
if (a_post()) {
    $mode = $_POST['mode'] ?? ''; $to = trim($_POST['to'] ?? '');
    if ($_POST['do'] === 'unpublish') {
        if ($mode === 'gone') $e = add_redirect($p['path'], null, 410, true, $id); elseif ($mode === 'redirect' && $to) $e = add_redirect($p['path'], $to, 301, true, $id); elseif ($mode === 'none') $e = ''; else $e = 'Choose what should happen to the old address.';
        if ($e) a_flash('err', $e); else { db()->prepare("UPDATE pages SET status='draft',updated_at=? WHERE id=?")->execute([now(), $id]); log_act('page_unpublish', "#$id {$p['title']} ($mode)"); a_flash('ok', 'Page unpublished.'); a_redirect("page_edit.php?id=$id"); }
    } else {
        $e = trash_page($id, $mode, $to);
        if ($e) a_flash('err', $e); else { a_flash('ok', 'Moved to trash. You can restore it for 30 days.'); a_redirect('pages.php?type=' . $p['type']); }
    }
    a_redirect("page_delete.php?id=$id");
}
$targets = db()->query("SELECT id,title,path FROM pages WHERE status='published' AND id!=" . $id . " AND template!='thanks' ORDER BY path")->fetchAll();
a_head('Delete or unpublish', 'Pages'); ?>
<div class="top"><h1>Delete or unpublish: <?= e($p['title']) ?></h1></div>
<?php if ($inb): ?><div class="flash warn"><b>These places still link to this page:</b><ul><?php foreach ($inb as $l): ?><li><?= e($l[0]) ?>: <a href="<?= e($l[2]) ?>"><?= e($l[1]) ?></a></li><?php endforeach; ?></ul>Fix them first, or they will point at a dead address.</div><?php endif; ?>
<form method="post" class="card"><?= a_csrf() ?><input type="hidden" name="id" value="<?= $id ?>">
<?php if ($live): ?><p>This page is live at <code><?= e(page_href($p)) ?></code>. Tell search engines what happened to the address:</p>
<label style="display:block;margin:8px 0"><input type="radio" name="mode" value="redirect" checked> Send visitors to another page (301 redirect, keeps ranking)</label>
<select name="to" style="max-width:420px"><?php foreach ($targets as $t): ?><option value="<?= e(page_href($t)) ?>"><?= e($t['title']) ?> (<?= e(page_href($t)) ?>)</option><?php endforeach; ?></select>
<label style="display:block;margin:8px 0"><input type="radio" name="mode" value="gone"> The page is gone for good (410)</label>
<label style="display:block;margin:8px 0"><input type="radio" name="mode" value="none"> Nothing, just unpublish (the address shows a 404). Only for unpublish.</label>
<?php else: ?><p>This page is not live, so no redirect is needed.</p><input type="hidden" name="mode" value="none"><?php endif; ?>
<p class="mt"><button class="btn g" name="do" value="unpublish">Unpublish only (keep as draft)</button> <button class="btn r" name="do" value="trash" onclick="return confirm('Move this page to the trash?')">Move to trash</button> <a class="btn g" href="page_edit.php?id=<?= $id ?>">Cancel</a></p></form>
<?php a_foot();
