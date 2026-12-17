<?php require __DIR__ . '/_a.php';
$type = in_array($_GET['type'] ?? '', ['service', 'area']) ? $_GET['type'] : 'page';
$status = $_GET['status'] ?? ''; $q = trim($_GET['q'] ?? '');
if (a_post()) {
    $pid = (int)($_POST['id'] ?? 0); $do = $_POST['do'] ?? ''; $p = $pid ? page_get($pid) : null;
    if ($do === 'restore' && $p) { restore_page($pid); a_flash('ok', 'Restored as a draft.'); }
    elseif ($do === 'duplicate' && $p) {
        $c = $p; unset($c['id']); $c['title'] .= ' (copy)'; $c['status'] = 'draft'; $c['system'] = 0; $c['placeholder'] = 1; $c['robots_index'] = 0; $c['canonical'] = ''; $c['published_at'] = null; $c['publish_at'] = null;
        $c['slug'] = slugify($p['slug'] . '-copy'); $n = 2; while (true) { $c['path'] = compute_path($c); $x = db()->prepare("SELECT 1 FROM pages WHERE path=?"); $x->execute([$c['path']]); if (!$x->fetch()) break; $c['slug'] = slugify($p['slug'] . '-copy-' . $n++); }
        if ($p['system']) { $c['type'] = 'page'; $c['template'] = in_array($p['template'], ['home', 'services', 'about', 'contact', 'thanks']) ? 'content' : $p['template']; $c['sections'] = '[]'; }
        $c['created_at'] = $c['updated_at'] = now(); $cols = array_keys($c);
        db()->prepare("INSERT INTO pages(" . implode(',', $cols) . ") VALUES(" . implode(',', array_fill(0, count($cols), '?')) . ")")->execute(array_values($c));
        $nid = (int)db()->lastInsertId(); log_act('page_duplicate', "#$pid -> #$nid"); a_flash('ok', 'Duplicated as a hidden placeholder draft. Edit it, then untick Placeholder and publish.'); a_redirect("page_edit.php?id=$nid");
    }
    elseif ($do === 'bulk_draft') {
        $n = 0; foreach ((array)($_POST['ids'] ?? []) as $i) { $pp = page_get((int)$i); if ($pp && !$pp['system'] && $pp['status'] === 'published') { db()->prepare("UPDATE pages SET status='draft',updated_at=? WHERE id=?")->execute([now(), $i]); $n++; } }
        log_act('bulk_draft', "$n pages"); a_flash('ok', "$n pages moved to draft. Their addresses now show 404. Use Delete or unpublish on a page if you want a redirect."); }
    a_redirect($_SERVER['REQUEST_URI']);
}
$where = $status === 'trash' ? "status='trash'" : "status!='trash'"; $args = [];
if ($type === 'page') $where .= " AND type='page'"; else { $where .= " AND type=?"; $args[] = $type; }
if (in_array($status, ['published', 'draft', 'scheduled'])) { $where .= " AND status=?"; $args[] = $status; }
if ($q !== '') { $where .= " AND (title LIKE ? OR path LIKE ?)"; array_push($args, "%$q%", "%$q%"); }
$s = db()->prepare("SELECT * FROM pages WHERE $where ORDER BY system DESC, CASE WHEN system=1 THEN id END, path"); $s->execute($args); $rows = $s->fetchAll();
// tree order for pages
if ($type === 'page' && $status !== 'trash' && $q === '') { $by = []; foreach ($rows as $r) $by[(int)$r['parent_id']][] = $r; $ord = []; $walk = function ($pid, $d) use (&$walk, &$ord, $by) { foreach ($by[$pid] ?? [] as $r) { $r['_d'] = $d; $ord[] = $r; $walk((int)$r['id'], $d + 1); } }; $walk(0, 0); $seen = array_column($ord, 'id'); foreach ($rows as $r) if (!in_array($r['id'], $seen)) { $r['_d'] = 0; $ord[] = $r; } $rows = $ord; }
$label = ['page' => 'Pages', 'service' => 'Services', 'area' => 'Area pages'][$type];
$trashN = (int)db()->query("SELECT COUNT(*) FROM pages WHERE status='trash' AND " . ($type === 'page' ? "type='page'" : "type=" . db()->quote($type)))->fetchColumn();
a_head($label, $label);
$base = 'pages.php?type=' . $type;
?>
<div class="top"><h1><?= e($label) ?></h1><span class="sp"></span>
<a class="btn b" href="page_edit.php?new=<?= e($type) ?>">New <?= $type === 'page' ? 'page' : ($type === 'service' ? 'service' : 'area page') ?></a>
<?php if ($type === 'page'): ?><a class="btn g" href="page_edit.php?new=page&template=hub">New section hub</a><?php endif; ?></div>
<?php if ($type === 'area'): ?><div class="flash warn">Only create pages for areas you really serve, and write each one from scratch. Near copies of each other are doorway pages and can hurt the whole site. New area pages start hidden (draft, noindex).</div><?php endif; ?>
<div class="top"><?php foreach (['' => 'All', 'published' => 'Published', 'draft' => 'Draft', 'scheduled' => 'Scheduled', 'trash' => "Trash ($trashN)"] as $k => $v): ?><a class="chip <?= $status === $k ? 'ok' : '' ?>" style="padding:6px 14px" href="<?= $base ?>&status=<?= $k ?>"><?= e($v) ?></a><?php endforeach; ?>
<form class="sp" style="max-width:320px;margin-left:auto"><input type="hidden" name="type" value="<?= e($type) ?>"><input type="hidden" name="status" value="<?= e($status) ?>"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Search title or address" style="margin:0"></form></div>
<form method="post"><?= a_csrf() ?><div class="card tw" style="padding:6px 10px"><table>
<tr><th style="width:30px"></th><th>Title</th><th>Address</th><th>Status</th><th>Updated</th><th></th></tr>
<?php foreach ($rows as $r): ?>
<tr><td><?php if (!$r['system'] && $r['status'] === 'published'): ?><input type="checkbox" name="ids[]" value="<?= $r['id'] ?>" aria-label="Select"><?php endif; ?></td>
<td style="padding-left:<?= 10 + 22 * ($r['_d'] ?? 0) ?>px"><a href="page_edit.php?id=<?= $r['id'] ?>"><b><?= e($r['title']) ?></b></a><?= $r['system'] ? ' <span class="chip">core</span>' : '' ?><?= $r['placeholder'] ? ' <span class="chip warn">placeholder</span>' : '' ?></td>
<td class="sm muted"><?= e(page_href($r)) ?></td>
<td><span class="chip <?= $r['status'] === 'published' ? 'ok' : ($r['status'] === 'scheduled' ? 'blue' : 'warn') ?>"><?= e($r['status']) ?></span><?= $r['status'] === 'scheduled' ? '<div class="sm muted">' . e($r['publish_at']) . '</div>' : '' ?></td>
<td class="sm muted"><?= e(substr($r['updated_at'], 0, 16)) ?></td>
<td class="right" style="white-space:nowrap">
<?php if ($r['status'] === 'trash'): ?><button class="btn g s" name="do" value="restore" onclick="this.form.id.value=<?= $r['id'] ?>">Restore</button>
<?php else: ?><a class="btn g s" href="<?= e(page_href($r)) ?>?preview=1" target="_blank" rel="noopener">Preview</a> <button class="btn g s" name="do" value="duplicate" onclick="this.form.id.value=<?= $r['id'] ?>">Duplicate</button><?php endif; ?></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="6" class="muted" style="padding:24px;text-align:center">Nothing here.</td></tr><?php endif; ?></table>
<input type="hidden" name="id" value="0"></div>
<?php if ($status !== 'trash'): ?><button class="btn g s" name="do" value="bulk_draft" onclick="return confirm('Move the ticked pages to draft?')">Move ticked to draft</button><?php endif; ?>
<?php if ($status === 'trash'): ?><p class="muted sm">Pages in the trash are removed for good after 30 days.</p><?php endif; ?></form>
<?php a_foot();
