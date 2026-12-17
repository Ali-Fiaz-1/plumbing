<?php require __DIR__ . '/_a.php';
if (a_post()) {
    $do = $_POST['do'] ?? ''; $mid = (int)($_POST['mid'] ?? 0);
    if ($do === 'upload') {
        $files = $_FILES['files'] ?? null; $n = 0; $errs = [];
        if ($files && is_array($files['name'])) foreach ($files['name'] as $i => $nm) { if ($files['error'][$i] === UPLOAD_ERR_NO_FILE) continue; [$ok, $msg] = media_upload(['name' => $nm, 'tmp_name' => $files['tmp_name'][$i], 'size' => $files['size'][$i], 'error' => $files['error'][$i]]); if ($ok) { $n++; log_act('media_upload', $nm); } else $errs[] = "$nm: $msg"; }
        if ($n) a_flash('ok', "$n image(s) uploaded. Add alt text to each one below."); if ($errs) a_flash('err', $errs);
    } elseif ($do === 'save' && $mid) {
        db()->prepare("UPDATE media SET alt=?,decorative=? WHERE id=?")->execute([trim($_POST['alt'] ?? ''), !empty($_POST['decorative']) ? 1 : 0, $mid]); log_act('media_alt', "#$mid"); a_flash('ok', 'Saved.');
        if (!empty($_FILES['replace']['name']) && $_FILES['replace']['error'] !== UPLOAD_ERR_NO_FILE) { [$ok, $msg] = media_upload($_FILES['replace'], $mid); log_act('media_replace', "#$mid"); a_flash($ok ? 'ok' : 'err', $msg); }
    } elseif ($do === 'delete' && $mid) {
        $m = db()->prepare("SELECT * FROM media WHERE id=?"); $m->execute([$mid]); $m = $m->fetch();
        if (!$m) a_flash('err', 'Not found.');
        elseif (media_usage($m['path'])) a_flash('err', 'This image is still used, so it cannot be deleted. Replace it where it is used first.');
        elseif (!str_starts_with($m['path'], 'uploads/')) a_flash('err', 'Built in site images cannot be deleted here.');
        else { media_delete_files($m['path']); db()->prepare("DELETE FROM media WHERE id=?")->execute([$mid]); log_act('media_delete', $m['path']); a_flash('ok', 'Deleted.'); }
    }
    a_redirect('media.php' . (!empty($_GET['missing']) ? '?missing=1' : ''));
}
$missing = !empty($_GET['missing']);
$rows = db()->query("SELECT * FROM media " . ($missing ? "WHERE decorative=0 AND TRIM(alt)=''" : '') . " ORDER BY id DESC")->fetchAll();
$nmiss = (int)db()->query("SELECT COUNT(*) FROM media WHERE decorative=0 AND TRIM(alt)=''")->fetchColumn();
a_head('Media', 'Media'); ?>
<div class="top"><h1>Media</h1><span class="sp"></span><a class="chip <?= $missing ? 'ok' : 'warn' ?>" style="padding:6px 14px" href="media.php<?= $missing ? '' : '?missing=1' ?>"><?= $missing ? 'Show all' : "Missing alt text ($nmiss)" ?></a></div>
<form method="post" enctype="multipart/form-data" class="card"><?= a_csrf() ?><input type="hidden" name="do" value="upload"><h2>Upload images</h2><input type="file" name="files[]" multiple accept="image/jpeg,image/png,image/gif,image/webp" required><p class="muted sm">JPG, PNG, GIF or WebP up to 8 MB. WebP and smaller sizes are made automatically.</p><button class="btn b">Upload</button></form>
<div class="grid g2"><?php foreach ($rows as $m): $use = media_usage($m['path']); ?>
<form method="post" enctype="multipart/form-data" class="card"><?= a_csrf() ?><input type="hidden" name="mid" value="<?= $m['id'] ?>"><div style="display:flex;gap:14px"><img class="thumb" style="width:110px;height:82px" src="/<?= e($m['path']) ?>" alt="<?= e($m['alt']) ?>" loading="lazy"><div class="sm"><b><?= e($m['path']) ?></b><br><?= (int)$m['w'] ?> x <?= (int)$m['h'] ?> &middot; <?= round($m['bytes'] / 1024) ?> KB<?= $m['bytes'] > 400000 ? ' <span class="chip warn">large</span>' : '' ?><?= pub_file(preg_replace('/\.(jpe?g|png|gif)$/i', '.webp', $m['path'])) ? ' <span class="chip ok">WebP</span>' : '' ?></div></div>
<label class="f mt">Alt text <small>Describe what the picture shows, for people who cannot see it.</small><input type="text" name="alt" value="<?= e($m['alt']) ?>"></label>
<label class="f" style="font-weight:400"><input type="checkbox" name="decorative" value="1" <?= $m['decorative'] ? 'checked' : '' ?>> Decorative (no alt text needed)</label>
<label class="f">Replace the file <small>Keeps the same address and alt text.</small><input type="file" name="replace" accept="image/*"></label>
<p class="sm muted">Used in: <?php if ($use): foreach ($use as $u): ?><a href="<?= e($u[2]) ?>"><?= e($u[0] . ': ' . $u[1]) ?></a>; <?php endforeach; else: ?>nowhere yet<?php endif; ?></p>
<button class="btn b s" name="do" value="save">Save</button> <button class="btn g s" name="do" value="delete" onclick="return confirm('Delete this image?')">Delete</button></form><?php endforeach; if (!$rows) echo '<p class="muted">Nothing to show.</p>'; ?></div>
<?php a_foot();
