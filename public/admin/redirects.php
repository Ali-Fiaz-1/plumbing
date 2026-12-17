<?php require __DIR__ . '/_a.php';
if (a_post()) {
    $do = $_POST['do'] ?? '';
    if ($do === 'add') {
        $e = add_redirect(trim($_POST['from'] ?? ''), trim($_POST['to'] ?? ''), (int)($_POST['code'] ?? 301));
        if ($e) a_flash('err', $e); else { log_act('redirect_add', ($_POST['from'] ?? '') . ' -> ' . ($_POST['to'] ?? '')); a_flash('ok', 'Redirect added.'); }
    } elseif ($do === 'delete') { db()->prepare("DELETE FROM redirects WHERE id=?")->execute([(int)$_POST['rid']]); log_act('redirect_delete', '#' . (int)$_POST['rid']); a_flash('ok', 'Removed.'); }
    elseif ($do === 'import' && !empty($_FILES['csv']['tmp_name'])) {
        $f = fopen($_FILES['csv']['tmp_name'], 'r'); $ok = 0; $bad = [];
        while (($r = fgetcsv($f)) !== false) { if (!isset($r[0]) || !isset($r[1]) || strtolower(trim($r[0])) === 'from') continue; $code = (int)($r[2] ?? 301) ?: 301; $e = add_redirect(trim($r[0]), trim($r[1]), $code); if ($e) $bad[] = trim($r[0]) . ': ' . $e; else $ok++; }
        fclose($f); log_act('redirect_import', "$ok added"); a_flash('ok', "$ok redirects imported."); if ($bad) a_flash('warn', $bad);
    } elseif ($do === 'clear404') { db()->prepare("DELETE FROM notfound WHERE path=?")->execute([$_POST['path'] ?? '']); }
    elseif ($do === 'fix404') {
        $e = add_redirect($_POST['path'] ?? '', trim($_POST['to'] ?? ''), 301); if ($e) a_flash('err', $e); else { db()->prepare("DELETE FROM notfound WHERE path=?")->execute([$_POST['path']]); log_act('redirect_add', ($_POST['path'] ?? '') . ' (from 404 log)'); a_flash('ok', 'Redirect created from the 404 log.'); }
    }
    a_redirect('redirects.php');
}
if (isset($_GET['export'])) { header('Content-Type: text/csv'); header('Content-Disposition: attachment; filename="redirects.csv"'); $o = fopen('php://output', 'w'); fputcsv($o, ['from', 'to', 'code']); foreach (db()->query("SELECT from_path,to_path,code FROM redirects ORDER BY id") as $r) fputcsv($o, $r); exit; }
$rows = db()->query("SELECT * FROM redirects ORDER BY id DESC")->fetchAll(); $nf = db()->query("SELECT * FROM notfound ORDER BY hits DESC,last_at DESC LIMIT 100")->fetchAll();
$targets = db()->query("SELECT id,title,path FROM pages WHERE status='published' ORDER BY path")->fetchAll();
a_head('Redirects and 404s', 'Redirects and 404s'); ?>
<div class="top"><h1>Redirects and 404s</h1><span class="sp"></span><a class="btn g" href="?export=1">Export CSV</a></div>
<div class="grid g2"><form method="post" class="card"><?= a_csrf() ?><input type="hidden" name="do" value="add"><h2>Add a redirect</h2>
<label class="f">From (old address)<input type="text" name="from" placeholder="/old-page/" required></label><label class="f">To (new address)<input type="text" name="to" list="tl" placeholder="/new-page/ or https://"></label><datalist id="tl"><?php foreach ($targets as $t): ?><option value="<?= e(page_href($t)) ?>"><?= e($t['title']) ?></option><?php endforeach; ?></datalist>
<label class="f">Type<select name="code"><option value="301">301 moved for good</option><option value="302">302 moved for now</option><option value="410">410 gone for good (no destination)</option></select></label><button class="btn b">Add</button>
<p class="muted sm mt">Chains are flattened to one hop. Loops are refused.</p></form>
<form method="post" enctype="multipart/form-data" class="card"><?= a_csrf() ?><input type="hidden" name="do" value="import"><h2>Import from CSV</h2><p class="muted sm">Columns: from, to, code (301, 302 or 410). Handy when moving from an old site.</p><input type="file" name="csv" accept=".csv,text/csv" required><p><button class="btn b mt">Import</button></p></form></div>
<div class="card tw"><h2>Redirects (<?= count($rows) ?>)</h2><table><tr><th>From</th><th>To</th><th>Type</th><th>Hits</th><th></th></tr><?php foreach ($rows as $r): ?><tr><td><code><?= e($r['from_path']) ?></code><?= $r['auto'] ? ' <span class="chip">auto</span>' : '' ?></td><td><code><?= e($r['to_path'] ?: 'gone') ?></code></td><td><?= (int)$r['code'] ?></td><td><?= (int)$r['hits'] ?></td><td><form method="post"><?= a_csrf() ?><input type="hidden" name="rid" value="<?= $r['id'] ?>"><button class="btn g s" name="do" value="delete" onclick="return confirm('Remove this redirect?')">Remove</button></form></td></tr><?php endforeach; if (!$rows) echo '<tr><td colspan="5" class="muted">None yet.</td></tr>'; ?></table></div>
<div class="card tw" id="log"><h2>404 log: addresses visitors tried that do not exist</h2><table><tr><th>Address</th><th>Hits</th><th>Last seen</th><th>Fix</th></tr><?php foreach ($nf as $r): ?><tr><td><code><?= e($r['path']) ?></code><div class="sm muted"><?= e($r['referrer']) ?></div></td><td><?= (int)$r['hits'] ?></td><td class="sm"><?= e($r['last_at']) ?></td><td><form method="post" style="display:flex;gap:6px"><?= a_csrf() ?><input type="hidden" name="path" value="<?= e($r['path']) ?>"><input type="text" name="to" list="tl" placeholder="Redirect to..." style="margin:0;min-width:160px" aria-label="Redirect to"><button class="btn g s" name="do" value="fix404">Redirect</button><button class="btn g s" name="do" value="clear404">Ignore</button></form></td></tr><?php endforeach; if (!$nf) echo '<tr><td colspan="4" class="muted">No 404s recorded.</td></tr>'; ?></table></div>
<?php a_foot();
