<?php require __DIR__ . '/_a.php';
if (a_post()) {
    $do = $_POST['do'] ?? ''; $fid = (int)($_POST['fid'] ?? 0);
    if ($do === 'save') {
        $qs = trim($_POST['q'] ?? ''); $as = trim($_POST['a'] ?? '');
        if ($qs === '' || $as === '') a_flash('err', 'Both the question and the answer are needed.');
        else {
            $owner = (int)($_POST['owner'] ?? 0); $vis = !empty($_POST['visible']) ? 1 : 0;
            if ($fid) db()->prepare("UPDATE faqs SET q=?,a=?,sort=?,owner_page_id=?,visible=? WHERE id=?")->execute([$qs, $as, (int)$_POST['sort'], $owner, $vis, $fid]);
            else { db()->prepare("INSERT INTO faqs(q,a,sort,owner_page_id,visible) VALUES(?,?,?,?,?)")->execute([$qs, $as, (int)$_POST['sort'], $owner, $vis]); $fid = (int)db()->lastInsertId(); if ($owner) db()->prepare("INSERT OR IGNORE INTO faq_pages(faq_id,page_id) VALUES(?,?)")->execute([$fid, $owner]); }
            db()->prepare("DELETE FROM faq_pages WHERE faq_id=?")->execute([$fid]);
            foreach ((array)($_POST['pages'] ?? []) as $pg) db()->prepare("INSERT OR IGNORE INTO faq_pages(faq_id,page_id) VALUES(?,?)")->execute([$fid, (int)$pg]);
            if ($owner) db()->prepare("INSERT OR IGNORE INTO faq_pages(faq_id,page_id) VALUES(?,?)")->execute([$fid, $owner]);
            log_act('faq_save', "#$fid"); a_flash('ok', 'FAQ saved.');
        }
    } elseif ($do === 'delete' && $fid) { db()->prepare("DELETE FROM faqs WHERE id=?")->execute([$fid]); db()->prepare("DELETE FROM faq_pages WHERE faq_id=?")->execute([$fid]); log_act('faq_delete', "#$fid"); a_flash('ok', 'FAQ deleted.'); }
    a_redirect('faqs.php');
}
$faqs = db()->query("SELECT * FROM faqs ORDER BY sort,id")->fetchAll(); $pages = db()->query("SELECT id,title FROM pages WHERE status!='trash' AND template NOT IN ('thanks') ORDER BY system DESC,title")->fetchAll();
$assign = []; foreach (db()->query("SELECT * FROM faq_pages") as $r) $assign[$r['faq_id']][] = $r['page_id'];
a_head('FAQs', 'FAQs'); ?>
<div class="top"><h1>FAQs</h1></div>
<p class="muted">Write a question once and show it on any page. FAQ schema for Google is only added on the "owning" page, so the same question is never marked up twice. Add the FAQ section to a page in its editor to display them.</p>
<?php foreach (array_merge($faqs, [['id' => 0, 'q' => '', 'a' => '', 'sort' => count($faqs) + 1, 'owner_page_id' => 1, 'visible' => 1]]) as $f): ?>
<form method="post" class="card"><?= a_csrf() ?><input type="hidden" name="fid" value="<?= $f['id'] ?>">
<h2><?= $f['id'] ? 'FAQ #' . $f['id'] : 'Add a new FAQ' ?></h2>
<label class="f">Question<input type="text" name="q" value="<?= e($f['q']) ?>"></label><label class="f">Answer<textarea name="a" rows="3"><?= e($f['a']) ?></textarea></label>
<div class="grid g3"><label class="f">Order<input type="number" name="sort" value="<?= (int)$f['sort'] ?>"></label>
<label class="f">Owning page (gets the schema)<select name="owner"><option value="0">None</option><?php foreach ($pages as $p): ?><option value="<?= $p['id'] ?>" <?= (int)$f['owner_page_id'] === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['title']) ?></option><?php endforeach; ?></select></label>
<label class="f" style="font-weight:400"><input type="checkbox" name="visible" value="1" <?= $f['visible'] ? 'checked' : '' ?>> Visible</label></div>
<div class="f">Show on these pages<div style="display:flex;flex-wrap:wrap;gap:6px 18px;margin-top:6px"><?php foreach ($pages as $p): ?><label style="font-weight:400"><input type="checkbox" name="pages[]" value="<?= $p['id'] ?>" <?= in_array($p['id'], $assign[$f['id']] ?? ($f['id'] ? [] : [1])) ? 'checked' : '' ?>> <?= e($p['title']) ?></label><?php endforeach; ?></div></div>
<button class="btn b" name="do" value="save">Save</button> <?php if ($f['id']): ?><button class="btn g" name="do" value="delete" onclick="return confirm('Delete this FAQ?')">Delete</button><?php endif; ?></form>
<?php endforeach; a_foot();
