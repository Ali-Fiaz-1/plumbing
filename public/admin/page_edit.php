<?php require __DIR__ . '/_a.php';
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$page = $id ? page_get($id) : null;
if ($id && (!$page || $page['status'] === 'trash')) { a_flash('err', 'Page not found.'); a_redirect('pages.php'); }
$newType = $page['type'] ?? (in_array($_GET['new'] ?? '', ['service', 'area']) ? $_GET['new'] : 'page');
$errors = []; $warns = []; $conflict = false; $posted = null;

// ---- autosave (AJAX): stored beside the page, never changes the live page
if (isset($_GET['autosave']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf(); header('Content-Type: application/json');
    $pid = (int)($_POST['id'] ?? 0);
    if ($pid) { db()->prepare("DELETE FROM revisions WHERE page_id=? AND kind='auto'")->execute([$pid]);
        $data = $_POST; unset($data['csrf']); db()->prepare("INSERT INTO revisions(page_id,kind,data,at,user) VALUES(?,?,?,?,?)")->execute([$pid, 'auto', http_build_query($data), now(), $_SESSION['username'] ?? '']); }
    echo json_encode(['ok' => (bool)$pid, 'at' => date('H:i:s')]); exit;
}
// ---- restore a revision
if (a_post() && ($_POST['do'] ?? '') === 'restore_rev' && $page) {
    $q = db()->prepare("SELECT * FROM revisions WHERE id=? AND page_id=? AND kind='save'"); $q->execute([(int)$_POST['rev'], $id]); $r = $q->fetch();
    if ($r) {
        $d = json_decode($r['data'], true); page_snapshot($page);
        $keep = ['id', 'system', 'type', 'template', 'created_at'];
        $cols = array_diff(array_keys($d), $keep); $cols = array_values(array_filter($cols, fn($c) => array_key_exists($c, $page)));
        if ($page['path'] !== $d['path'] && !$page['system']) { add_redirect($page['path'], $d['path'], 301, true, $id); }
        db()->prepare("UPDATE pages SET " . implode(',', array_map(fn($c) => "$c=?", $cols)) . ",updated_at=? WHERE id=?")->execute([...array_map(fn($c) => $d[$c], $cols), now(), $id]);
        log_act('page_restore_rev', "#$id rev {$r['id']}"); a_flash('ok', 'Older version restored. Check it, then publish if needed.');
    }
    a_redirect("page_edit.php?id=$id");
}
// ---- save
if (a_post() && isset($_POST['action'])) {
    $posted = $_POST;
    if ($page && empty($_POST['force']) && ($_POST['loaded_at'] ?? '') !== '' && $_POST['loaded_at'] !== $page['updated_at']) {
        $conflict = true; $errors[] = 'Someone else saved this page at ' . $page['updated_at'] . ' (after you opened it). Your changes were not saved. Tick "Overwrite the newer version" to save anyway.';
    } else {
        $in = $_POST; $in['type'] = $newType;
        [$errors, $warns, $nid] = save_page($id ?: null, $in, $_POST['action']);
        if (!$errors) {
            db()->prepare("DELETE FROM revisions WHERE page_id=? AND kind='auto'")->execute([$nid]);
            a_flash('ok', $_POST['action'] === 'publish' ? 'Published.' : ($_POST['action'] === 'schedule' ? 'Scheduled.' : 'Saved.'));
            if ($warns) a_flash('warn', $warns);
            a_redirect("page_edit.php?id=$nid" . (!empty($_POST['tab']) ? '#' . preg_replace('/\W/', '', $_POST['tab']) : ''));
        }
    }
}
// ---- build the row shown in the form
$row = $page ?: ['id' => 0, 'type' => $newType, 'template' => $newType === 'service' ? 'service' : (($_GET['template'] ?? '') === 'hub' ? 'hub' : 'content'), 'system' => 0, 'slug' => '', 'parent_id' => null, 'path' => '', 'title' => '', 'h1' => '', 'status' => 'draft', 'publish_at' => '', 'placeholder' => $newType === 'area' ? 1 : 0, 'sort' => 0, 'listed' => 1,
    'seo_title' => '', 'seo_desc' => '', 'canonical' => '', 'robots_index' => $newType === 'area' ? 0 : 1, 'robots_follow' => 1, 'in_sitemap' => 1, 'focus_kw' => '', 'og_title' => '', 'og_desc' => '', 'og_image' => '', 'tw_title' => '', 'tw_desc' => '', 'tw_image' => '', 'custom_jsonld' => '', 'head_code' => '', 'redirect_to' => '', 'summary' => '', 'image' => $newType === 'service' ? 'img/walldrill.jpg' : '', 'sections' => '[]', 'locale' => 'en-US', 'updated_at' => '', 'created_at' => '', 'published_at' => ''];
$autoNote = null;
if ($page) { $q = db()->prepare("SELECT * FROM revisions WHERE page_id=? AND kind='auto' AND at>?"); $q->execute([$id, $page['updated_at']]); $autoNote = $q->fetch() ?: null; }
$src = $posted;
if (!$src && $autoNote && isset($_GET['restore_auto'])) { parse_str($autoNote['data'], $src); }
if ($src) {
    foreach (['title', 'h1', 'seo_title', 'seo_desc', 'canonical', 'focus_kw', 'og_title', 'og_desc', 'og_image', 'tw_title', 'tw_desc', 'tw_image', 'redirect_to', 'summary', 'image', 'custom_jsonld', 'head_code', 'slug', 'publish_at'] as $k) if (isset($src[$k])) $row[$k] = $src[$k];
    $row['robots_index'] = !empty($src['robots_index']) ? 1 : 0; $row['robots_follow'] = !empty($src['robots_follow']) ? 1 : 0; $row['in_sitemap'] = !empty($src['in_sitemap']) ? 1 : 0; $row['placeholder'] = !empty($src['placeholder']) ? 1 : 0;
    if (isset($src['parent_id'])) $row['parent_id'] = $src['parent_id'] === '' ? null : (int)$src['parent_id'];
    $row['sections'] = json_encode(build_sections_from_post($src));
}
$secs = page_sections($row); $types = section_types();
$allFaqs = db()->query("SELECT * FROM faqs ORDER BY sort,id")->fetchAll();
$myFaqs = $id ? array_column(db()->query("SELECT faq_id FROM faq_pages WHERE page_id=" . (int)$id)->fetchAll(), 'faq_id') : [];
if ($src && isset($src['faq_ids'])) $myFaqs = array_map('intval', (array)$src['faq_ids']);
$parents = db()->query("SELECT id,title,path FROM pages WHERE system=0 AND type='page' AND status!='trash' AND template IN ('content','hub') ORDER BY path")->fetchAll();
$revs = $id ? db()->query("SELECT id,at,user FROM revisions WHERE page_id=" . (int)$id . " AND kind='save' ORDER BY id DESC LIMIT 25")->fetchAll() : [];
$typeName = ['page' => 'page', 'service' => 'service', 'area' => 'area page'][$row['type']];
a_head(($id ? 'Edit ' : 'New ') . $typeName, $row['type'] === 'service' ? 'Services' : ($row['type'] === 'area' ? 'Area pages' : 'Pages'));
$fieldVal = fn($sec, $f) => $sec['data'][$f['k']] ?? $f['default'];
function nm(string $t, string $k): string { return "sec[$t][d][$k]"; }
?>
<form method="post" id="pf" data-id="<?= (int)$id ?>" autocomplete="off">
<?= a_csrf() ?><input type="hidden" name="id" value="<?= (int)$id ?>"><input type="hidden" name="loaded_at" value="<?= e($page['updated_at'] ?? '') ?>"><input type="hidden" name="tab" id="tabField" value="">
<div class="top"><h1><?= $id ? e($row['title']) : 'New ' . e($typeName) ?></h1>
  <span class="chip <?= $row['status'] === 'published' ? 'ok' : ($row['status'] === 'scheduled' ? 'blue' : 'warn') ?>"><?= e($row['status']) ?></span>
  <?php if ($row['placeholder']): ?><span class="chip warn">placeholder, hidden</span><?php endif; ?>
  <span class="sp"></span>
  <?php if ($id): ?><a class="btn g s" href="<?= e(page_href($row)) ?>?preview=1" target="_blank" rel="noopener">Preview</a><button type="button" class="btn g s" id="pvPhone">Phone view</button><?php endif; ?>
  <span class="muted sm" id="autoMsg"></span></div>
<?php if ($errors): ?><div class="flash err" role="alert"><b>Not saved.</b><ul><?php foreach ($errors as $x) echo '<li>' . e($x) . '</li>'; ?></ul></div><?php endif; ?>
<?php if ($conflict): ?><label class="flash warn" style="display:block"><input type="checkbox" name="force" value="1"> Overwrite the newer version</label><?php endif; ?>
<?php if ($autoNote && !isset($_GET['restore_auto']) && !$posted): ?><div class="flash warn">An autosaved draft from <?= e($autoNote['at']) ?> is newer than the saved page. <a href="page_edit.php?id=<?= $id ?>&restore_auto=1">Load the autosave</a></div><?php endif; ?>
<?php if (isset($_GET['restore_auto'])): ?><div class="flash warn">Autosave loaded. Review and press Save to keep it.</div><?php endif; ?>
<div class="tabs" role="tablist"><?php foreach (['content' => 'Content', 'url' => 'URL & Parent', 'seo' => 'SEO', 'social' => 'Social', 'advanced' => 'Advanced'] as $k => $l): ?><button type="button" role="tab" data-tab="<?= $k ?>"><?= $l ?></button><?php endforeach; ?></div>

<div class="pane" id="p-content">
<div class="card">
  <label class="f">Page title <small>Used in menus, lists and the admin. Not shown as the main heading.</small><input type="text" name="title" value="<?= e($row['title']) ?>" required></label>
  <p class="muted sm" style="margin:0 0 12px">Tip: write <b>{city}</b>, <b>{state}</b>, <b>{brand}</b> or <b>{phone}</b> in any heading, text or SEO field and it is filled in from Settings when the page is shown. Wrap a word in *stars* to make it an italic accent in headings.</p>
  <label class="f">H1, the main heading on the page <span class="cnt" data-for="h1"></span><input type="text" name="h1" id="h1" value="<?= e($row['h1']) ?>"></label>
  <?php if ($row['type'] === 'service'): ?>
  <label class="f">Short description <small>Shown in the services list on the home and services pages.</small><textarea name="summary" rows="2"><?= e($row['summary']) ?></textarea></label>
  <label class="f">List image <small>Used in the services list and the hover preview.</small><span class="imgpick"><input type="text" name="image" value="<?= e($row['image']) ?>"><button type="button" class="btn g s pickimg">Choose</button></span></label>
  <?php endif; ?>
</div>
<p class="muted sm">Sections appear on the page in this order. Use the arrows to move them and the box to hide or show them.</p>
<div id="secs">
<?php foreach ($secs as $s): $def = $types[$s['type']]; if ($s['type'] === 'faq' || ($s['type'] === 'cta' && false)) {} ?>
  <div class="sec <?= $s['visible'] ? '' : 'off' ?>" data-type="<?= e($s['type']) ?>">
    <div class="sh"><b><?= e($def['label']) ?></b>
      <?php if (empty($def['fixed'])): ?><label class="sm"><input type="checkbox" name="sec[<?= e($s['type']) ?>][visible]" value="1" <?= $s['visible'] ? 'checked' : '' ?> class="vis"> Show</label><?php else: ?><span class="chip">always shown</span><input type="hidden" name="sec[<?= e($s['type']) ?>][visible]" value="1"><?php endif; ?>
      <button type="button" class="mv up" aria-label="Move up">&uarr;</button><button type="button" class="mv dn" aria-label="Move down">&darr;</button><button type="button" class="mv tg" aria-label="Open or close">+</button></div>
    <div class="sb">
    <?php if (!$def['fields']): ?><p class="muted sm">Nothing to edit here. It fills itself from your other content.</p><?php endif; ?>
    <?php foreach ($def['fields'] as $f): $v = $fieldVal($s, $f); $n = nm($s['type'], $f['k']); ?>
      <?php if ($f['type'] === 'text'): ?><label class="f"><?= e($f['label']) ?><input type="text" name="<?= e($n) ?>" value="<?= e($v) ?>"></label>
      <?php elseif ($f['type'] === 'textarea'): ?><label class="f"><?= e($f['label']) ?><textarea name="<?= e($n) ?>" rows="4"><?= e($v) ?></textarea></label>
      <?php elseif ($f['type'] === 'image'): ?><label class="f"><?= e($f['label']) ?><span class="imgpick"><input type="text" name="<?= e($n) ?>" value="<?= e($v) ?>"><button type="button" class="btn g s pickimg">Choose</button></span></label>
      <?php elseif ($f['type'] === 'rich'): ?><div class="f"><?= e($f['label']) ?>
        <div class="rte-bar" data-for="<?= e($n) ?>"><select class="fmt" aria-label="Text style"><option value="p">Paragraph</option><option value="h2">Heading 2</option><option value="h3">Heading 3</option><option value="h4">Heading 4</option><option value="h5">Heading 5</option><option value="h6">Heading 6</option><option value="blockquote">Quote</option></select>
          <button type="button" data-c="bold"><b>B</b></button><button type="button" data-c="italic"><i>I</i></button><button type="button" data-c="insertUnorderedList">List</button><button type="button" data-c="insertOrderedList">1. List</button><button type="button" data-c="table">Table</button><button type="button" data-c="linkpage">Link to page</button><button type="button" data-c="linkext">Link to address</button><button type="button" data-c="unlink">Remove link</button><button type="button" data-c="media">Image</button><button type="button" data-c="clean">Clear format</button></div>
        <div class="rte" contenteditable="true" role="textbox" aria-multiline="true" aria-label="<?= e($f['label']) ?>"><?= $v ?></div><textarea name="<?= e($n) ?>" hidden><?= e($v) ?></textarea></div>
      <?php elseif ($f['type'] === 'list'): ?><div class="f"><?= e($f['label']) ?>
        <div class="rows" data-name="<?= e($n) ?>" data-a="<?= e($f['sub'][0]) ?>" data-b="<?= e($f['sub'][1]) ?>">
        <?php foreach ((array)$v as $i => $it): ?><div class="row2" style="display:flex;gap:8px;margin:6px 0"><input type="text" name="<?= e($n) ?>[<?= $i ?>][0]" value="<?= e($it[0] ?? '') ?>" placeholder="<?= e($f['sub'][0]) ?>"><input type="text" name="<?= e($n) ?>[<?= $i ?>][1]" value="<?= e($it[1] ?? '') ?>" placeholder="<?= e($f['sub'][1]) ?>"><button type="button" class="btn g s rm" aria-label="Remove">&times;</button></div><?php endforeach; ?></div>
        <button type="button" class="btn g s addrow">Add row</button></div>
      <?php endif; ?>
    <?php endforeach; ?>
    <?php if ($s['type'] === 'faq'): ?><div class="f">Questions shown on this page <small>Edit the questions themselves under FAQs. Schema is only added on the page that owns the question.</small>
      <?php foreach ($allFaqs as $fq): ?><label style="display:flex;gap:8px;align-items:flex-start;margin:6px 0;font-weight:400"><input type="checkbox" name="faq_ids[]" value="<?= $fq['id'] ?>" <?= in_array($fq['id'], $myFaqs) ? 'checked' : '' ?>> <span><?= e($fq['q']) ?></span></label><?php endforeach; if (!$allFaqs) echo '<span class="muted">No FAQs yet. <a href="faqs.php">Add some</a>.</span>'; ?><input type="hidden" name="faq_ids[]" value="0"></div><?php endif; ?>
    </div></div>
<?php endforeach; ?>
</div></div>

<div class="pane" id="p-url"><div class="card">
<?php if ($row['system']): ?><p>This is a core page. Its address <code><?= e($row['path']) ?></code> is fixed so existing links and search results keep working.</p>
<?php else: ?>
<label class="f">Address ending (slug) <small>Lower case letters, numbers and hyphens.</small><input type="text" name="slug" id="slug" value="<?= e($row['slug']) ?>" placeholder="auto from title"></label>
<?php if ($row['type'] === 'page'): ?><label class="f">Parent page<select name="parent_id" id="parent"><option value="">None (top level)</option><?php foreach ($parents as $pp) if ($pp['id'] != $id): ?><option value="<?= $pp['id'] ?>" <?= (string)$row['parent_id'] === (string)$pp['id'] ? 'selected' : '' ?>><?= e($pp['title']) ?> (<?= e($pp['path']) ?>)</option><?php endif; ?></select></label>
<?php elseif ($row['type'] === 'service'): ?><p class="muted sm">Services live under /services/.</p>
<?php else: ?><p class="muted sm">Area pages live under /areas/. New ones start as hidden placeholders. Only publish an area you really serve.</p><?php endif; ?>
<p class="sm">Full address: <code id="fullpath"><?= e($row['path'] ?: '(set after saving)') ?></code></p>
<p class="muted sm">If you change the address of a live page, a 301 redirect from the old address is added automatically, for child pages too.</p>
<?php endif; ?>
<?php if ($row['type'] === 'service'): ?><label class="f">Order in lists<input type="number" name="sort" value="<?= (int)$row['sort'] ?>"></label>
<label class="f" style="font-weight:400"><input type="checkbox" name="listed" value="1" <?= $row['listed'] ? 'checked' : '' ?>> Show in the services list and the quote form</label><?php endif; ?>
</div></div>

<div class="pane" id="p-seo"><div class="card">
<label class="f">SEO title <span class="cnt" data-for="seo_title" data-max="60"></span><input type="text" name="seo_title" id="seo_title" value="<?= e($row['seo_title']) ?>"></label>
<label class="f">Meta description <span class="cnt" data-for="seo_desc" data-max="160"></span><textarea name="seo_desc" id="seo_desc" rows="3"><?= e($row['seo_desc']) ?></textarea></label>
<div class="serp" aria-label="Google preview"><div class="u" id="sU"></div><div class="t" id="sT"></div><div class="d" id="sD"></div></div>
<label class="f mt">Focus keyword <small>The main phrase this page should rank for, e.g. "plumber Houston".</small><input type="text" name="focus_kw" id="focus_kw" value="<?= e($row['focus_kw']) ?>"></label>
<ul id="kwchk" class="sm" style="margin:0 0 14px 18px"></ul>
<label class="f">Canonical address <small>Leave empty to use the page's own address. Full URL only.</small><input type="url" name="canonical" value="<?= e($row['canonical']) ?>" placeholder="https://"></label>
<div class="grid g2"><label class="f" style="font-weight:400"><input type="checkbox" name="robots_index" value="1" <?= $row['robots_index'] ? 'checked' : '' ?>> Allow search engines to index this page</label>
<label class="f" style="font-weight:400"><input type="checkbox" name="robots_follow" value="1" <?= $row['robots_follow'] ? 'checked' : '' ?>> Allow search engines to follow links</label>
<label class="f" style="font-weight:400"><input type="checkbox" name="in_sitemap" value="1" <?= $row['in_sitemap'] ? 'checked' : '' ?>> Include in sitemap.xml</label>
<label class="f" style="font-weight:400"><input type="checkbox" name="placeholder" value="1" <?= $row['placeholder'] ? 'checked' : '' ?>> Placeholder page (hidden, noindex, no sitemap)</label></div>
</div></div>

<div class="pane" id="p-social"><div class="card">
<p class="muted sm">Empty fields fall back to the SEO title and description.</p>
<label class="f">Open Graph title (Facebook, LinkedIn)<input type="text" name="og_title" value="<?= e($row['og_title']) ?>"></label>
<label class="f">Open Graph description<textarea name="og_desc" rows="2"><?= e($row['og_desc']) ?></textarea></label>
<label class="f">Share image <small>About 1200 by 630 pixels works best.</small><span class="imgpick"><input type="text" name="og_image" value="<?= e($row['og_image']) ?>"><button type="button" class="btn g s pickimg">Choose</button></span></label>
<label class="f">Twitter / X title<input type="text" name="tw_title" value="<?= e($row['tw_title']) ?>"></label>
<label class="f">Twitter / X description<textarea name="tw_desc" rows="2"><?= e($row['tw_desc']) ?></textarea></label>
<label class="f">Twitter / X image<span class="imgpick"><input type="text" name="tw_image" value="<?= e($row['tw_image']) ?>"><button type="button" class="btn g s pickimg">Choose</button></span></label>
</div></div>

<div class="pane" id="p-advanced"><div class="card">
<label class="f">Custom JSON-LD <small>Extra structured data for this page. Must be valid JSON.</small><textarea name="custom_jsonld" rows="6" style="font-family:monospace"><?= e($row['custom_jsonld']) ?></textarea></label>
<label class="f">Extra code for the head <small>Advanced. Verification tags or small scripts.</small><textarea name="head_code" rows="3" style="font-family:monospace"><?= e($row['head_code']) ?></textarea></label>
<label class="f">Redirect this page elsewhere (301) <small>Visitors to this page are sent to the address below. Leave empty normally.</small><input type="text" name="redirect_to" value="<?= e($row['redirect_to']) ?>" placeholder="/other-page/ or https://"></label>
<?php if ($revs): ?><h2 style="font-size:15px;margin:20px 0 8px">Earlier versions</h2><div class="tw"><table><tr><th>Saved</th><th>By</th><th></th></tr><?php foreach ($revs as $r): ?><tr><td><?= e($r['at']) ?></td><td><?= e($r['user']) ?></td><td><button class="btn g s" form="rf<?= $r['id'] ?>" onclick="return confirm('Restore this version? The current one is kept in the list.')">Restore</button></td></tr><?php endforeach; ?></table></div><?php endif; ?>
<p class="muted sm mt">Created <?= e($row['created_at'] ?: 'now') ?> &middot; Updated <?= e($row['updated_at'] ?: 'never') ?><?= $row['status'] === 'scheduled' ? ' &middot; goes live ' . e($row['publish_at']) : '' ?></p>
</div></div>

<div class="card savebar" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;z-index:5">
  <button class="btn" name="action" value="draft"><?= $row['system'] ? 'Save' : 'Save draft' ?></button>
  <?php if (!$row['system']): ?><button class="btn b" name="action" value="publish"><?= $row['status'] === 'published' ? 'Update live page' : 'Publish' ?></button>
  <span style="display:flex;gap:6px;align-items:center"><input type="datetime-local" name="publish_at" style="width:auto;margin:0" value="<?= e($row['publish_at'] ? str_replace(' ', 'T', substr($row['publish_at'], 0, 16)) : '') ?>" aria-label="Schedule time"><button class="btn g" name="action" value="schedule">Schedule</button></span>
  <?php else: ?><button class="btn b" name="action" value="publish">Save and publish</button><?php endif; ?>
  <?php if ($id && !$row['system']): ?><a class="btn g" href="page_delete.php?id=<?= $id ?>">Delete or unpublish</a><?php endif; ?>
</div>
</form>
<?php foreach ($revs as $r): ?><form id="rf<?= $r['id'] ?>" method="post"><?= a_csrf() ?><input type="hidden" name="do" value="restore_rev"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="rev" value="<?= $r['id'] ?>"></form><?php endforeach; ?>

<div class="modal" id="phoneModal"><div style="max-width:420px;text-align:center"><p class="sm muted">Phone width (375px). Shows the last saved version.</p><iframe style="width:375px;max-width:100%;height:70vh;border:1px solid #ccc;border-radius:12px" id="phoneFrame"></iframe><p><button class="btn g" onclick="document.getElementById('phoneModal').classList.remove('on')">Close</button></p></div></div>
<div class="modal" id="mediaModal"><div><h2>Choose an image</h2><div class="mgrid" id="mediaList"></div><p><a href="media.php" target="_blank">Upload new in Media</a> &middot; <button type="button" class="btn g s" id="mediaClose">Close</button></p></div></div>
<div class="modal" id="pageModal"><div><h2>Link to a page</h2><input type="search" id="pageQ" placeholder="Search pages"><div id="pageList" style="margin-top:10px"></div><p><button type="button" class="btn g s" id="pageClose">Close</button></p></div></div>
<div class="modal" id="linkModal"><div style="max-width:480px"><h2>Link to an address</h2><label class="f">Address<input type="url" id="lkUrl" placeholder="https://"></label><label style="display:block;margin:6px 0"><input type="checkbox" id="lkNew"> Open in a new tab</label><label style="display:block;margin:6px 0"><input type="checkbox" id="lkNo"> nofollow</label><label style="display:block;margin:6px 0"><input type="checkbox" id="lkSp"> sponsored</label><p><button type="button" class="btn" id="lkOk">Add link</button> <button type="button" class="btn g" id="lkCancel">Cancel</button></p></div></div>
<script>window.SITE={csrf:<?= json_encode(csrf()) ?>,suffix:<?= json_encode(c('title_suffix')) ?>,base:<?= json_encode(site_url()) ?>,brand:<?= json_encode(c('brand')) ?>,path:<?= json_encode($row['path'] ?: '/...') ?>,href:<?= json_encode($id ? page_href($row) : '') ?>};</script>
<script src="../assets/admin.js"></script>
<?php a_foot();
