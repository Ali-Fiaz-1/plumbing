<?php require __DIR__ . '/_a.php';
if (a_post()) {
    $id = (int)$_POST['id'];
    if (($_POST['do'] ?? '') === 'delete') { db()->prepare("DELETE FROM leads WHERE id=?")->execute([$id]); log_act('lead_delete', "#$id"); }
    elseif (isset(STATUSES[$_POST['status'] ?? ''])) { db()->prepare("UPDATE leads SET status=?,updated_at=? WHERE id=?")->execute([$_POST['status'], now(), $id]); log_act('lead_status', "#$id {$_POST['status']}"); }
    a_redirect('leads.php?' . http_build_query(['status' => $_GET['status'] ?? '', 'q' => $_GET['q'] ?? '']));
}
$st = $_GET['status'] ?? ''; $q = trim($_GET['q'] ?? '');
$sql = "SELECT * FROM leads WHERE 1"; $p = [];
if ($st !== '') { $sql .= " AND status=?"; $p[] = $st; }
if ($q !== '') { $sql .= " AND (name LIKE ? OR phone LIKE ? OR email LIKE ?)"; array_push($p, "%$q%", "%$q%", "%$q%"); }
$s = db()->prepare($sql . " ORDER BY id DESC LIMIT 500"); $s->execute($p); $leads = $s->fetchAll();
$counts = array_column(db()->query("SELECT status,COUNT(*) n FROM leads GROUP BY status")->fetchAll(), 'n', 'status');
a_head('Enquiries', 'Enquiries'); ?>
<div class="top"><h1>Enquiries</h1><span class="sp"></span><a class="btn g" href="lead.php?new=1">Add call or WhatsApp enquiry</a><a class="btn g" href="export.php">Export CSV</a></div>
<div class="top"><?php foreach (['' => 'All'] + STATUSES as $k => $v): ?><a class="chip <?= $st === $k ? 'ok' : '' ?>" style="padding:6px 14px" href="?status=<?= e($k) ?>"><?= e($v) ?> <b><?= $k === '' ? array_sum($counts) : ($counts[$k] ?? 0) ?></b></a><?php endforeach; ?>
<form style="max-width:300px;margin-left:auto"><input type="hidden" name="status" value="<?= e($st) ?>"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Search name, phone, email" style="margin:0"></form></div>
<div class="card tw" style="padding:6px 10px"><table><tr><th>Date</th><th>Lead</th><th>Jobs</th><th>Source</th><th>Status</th><th></th></tr>
<?php foreach ($leads as $l): ?><tr><td class="sm" style="white-space:nowrap"><?= e(substr($l['created_at'], 0, 16)) ?></td>
<td><a href="lead.php?id=<?= $l['id'] ?>"><b><?= e($l['name']) ?></b></a><div><a href="tel:<?= e($l['phone']) ?>"><?= e($l['phone']) ?></a></div><div class="sm muted"><?= e($l['city']) ?></div></td>
<td style="max-width:300px"><?= e($l['tasks'] ?: $l['message']) ?></td><td class="sm"><?= e(LEAD_SOURCES[$l['source']] ?? $l['source']) ?><div class="muted"><?= e($l['origin']) ?></div></td>
<td><form method="post"><?= a_csrf() ?><input type="hidden" name="id" value="<?= $l['id'] ?>"><select name="status" onchange="this.form.submit()" style="width:auto;margin:0" aria-label="Status"><?php foreach (STATUSES as $k => $v): ?><option value="<?= $k ?>" <?= $l['status'] === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></form></td>
<td><form method="post" onsubmit="return confirm('Delete this enquiry?')"><?= a_csrf() ?><input type="hidden" name="id" value="<?= $l['id'] ?>"><button class="btn g s" name="do" value="delete">Delete</button></form></td></tr>
<?php endforeach; if (!$leads): ?><tr><td colspan="6" class="muted" style="padding:24px;text-align:center">No enquiries yet.</td></tr><?php endif; ?></table></div>
<?php a_foot();
