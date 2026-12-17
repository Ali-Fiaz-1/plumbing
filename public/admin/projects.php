<?php require __DIR__ . '/_a.php';
if (a_post()) {
    $do = $_POST['do'] ?? ''; $pid = (int)($_POST['pid'] ?? 0);
    if ($do === 'delete' && $pid) { db()->prepare("DELETE FROM projects WHERE id=?")->execute([$pid]); log_act('project_delete', "#$pid"); a_flash('ok', 'Removed.'); }
    elseif ($do === 'save') {
        $t = trim($_POST['title'] ?? ''); $img = ltrim(trim($_POST['image'] ?? ''), '/');
        $m = $img ? media_get($img) : null;
        if ($t === '' || $img === '') a_flash('err', 'A title and a photo are needed.');
        elseif (!$m) a_flash('err', 'That photo is not in the Media library. Upload it there first.');
        elseif (!$m['decorative'] && trim($m['alt']) === '') a_flash('err', 'That photo has no alt text. Add it in Media first.');
        else {
            $args = [$t, $img, (int)($_POST['service_id'] ?? 0) ?: null, trim($_POST['area'] ?? ''), (int)$_POST['sort'], !empty($_POST['visible']) ? 1 : 0, max(0, min(2, (int)$_POST['col']))];
            if ($pid) db()->prepare("UPDATE projects SET title=?,image=?,service_id=?,area=?,sort=?,visible=?,col=? WHERE id=?")->execute([...$args, $pid]);
            else db()->prepare("INSERT INTO projects(title,image,service_id,area,sort,visible,col) VALUES(?,?,?,?,?,?,?)")->execute($args);
            log_act('project_save', $t); a_flash('ok', 'Saved.');
        }
    }
    a_redirect('projects.php');
}
$rows = db()->query("SELECT * FROM projects ORDER BY sort,id")->fetchAll(); $rows[] = ['id' => 0, 'title' => '', 'image' => '', 'service_id' => null, 'area' => '', 'sort' => count($rows) + 1, 'visible' => 1, 'col' => 0];
$svc = services_all();
a_head('Projects', 'Projects'); ?>
<div class="top"><h1>Projects (photo gallery)</h1></div><p class="muted">These photos fill the mosaic gallery on the home page. The order decides each photo's place and size. The alt text comes from the Media library.</p>
<datalist id="mlist"><?php foreach (db()->query("SELECT path FROM media ORDER BY id DESC") as $mm): ?><option value="<?= e($mm['path']) ?>"><?php endforeach; ?></datalist>
<div class="grid g2"><?php foreach ($rows as $r): $m = $r['image'] ? media_get($r['image']) : null; ?>
<form method="post" class="card"><?= a_csrf() ?><input type="hidden" name="pid" value="<?= $r['id'] ?>"><div style="display:flex;gap:12px"><?php if ($r['image']): ?><img class="thumb" src="/<?= e($r['image']) ?>" alt="<?= e($m['alt'] ?? '') ?>"><?php endif; ?><b><?= $r['id'] ? e($r['title']) : 'Add a photo' ?></b></div>
<label class="f">Title<input type="text" name="title" value="<?= e($r['title']) ?>"></label>
<label class="f">Photo (path from Media)<span class="imgpick"><input type="text" name="image" list="mlist" value="<?= e($r['image']) ?>" placeholder="start typing a media path"></span><small>Upload in <a href="media.php">Media</a> first, then pick it here.</small></label>
<div class="grid g2"><label class="f">Service<select name="service_id"><option value="0">(none)</option><?php foreach ($svc as $s): ?><option value="<?= $s['id'] ?>" <?= (int)$r['service_id'] === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['title']) ?></option><?php endforeach; ?></select></label><label class="f">Area<input type="text" name="area" value="<?= e($r['area']) ?>"></label>
<label class="f">Spare (not used by this design)<input type="number" name="col" min="0" max="2" value="<?= (int)$r['col'] ?>"></label><label class="f">Order<input type="number" name="sort" value="<?= (int)$r['sort'] ?>"></label></div>
<label class="f" style="font-weight:400"><input type="checkbox" name="visible" value="1" <?= $r['visible'] ? 'checked' : '' ?>> Show on the site</label>
<button class="btn b" name="do" value="save">Save</button> <?php if ($r['id']): ?><button class="btn g" name="do" value="delete" onclick="return confirm('Remove this photo from the gallery?')">Remove</button><?php endif; ?></form><?php endforeach; ?></div>
<?php a_foot();
