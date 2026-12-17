<?php require __DIR__ . '/_a.php';
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
if (a_post()) {
    $stt = isset(STATUSES[$_POST['status'] ?? '']) ? $_POST['status'] : 'new'; $src = isset(LEAD_SOURCES[$_POST['source'] ?? '']) ? $_POST['source'] : 'other';
    if (!$id) {
        $n = now(); db()->prepare("INSERT INTO leads(name,phone,email,city,tasks,message,source,origin,status,value,notes,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)")->execute([trim($_POST['name'] ?? '') ?: 'Unknown', trim($_POST['phone'] ?? ''), trim($_POST['email'] ?? ''), trim($_POST['city'] ?? ''), trim($_POST['tasks'] ?? ''), trim($_POST['message'] ?? ''), $src, 'manual', $stt, (float)($_POST['value'] ?? 0), $_POST['notes'] ?? '', $n, $n]);
        $id = (int)db()->lastInsertId(); log_act('lead_add', "#$id $src");
    } else { db()->prepare("UPDATE leads SET status=?,source=?,value=?,notes=?,updated_at=? WHERE id=?")->execute([$stt, $src, (float)$_POST['value'], $_POST['notes'] ?? '', now(), $id]); log_act('lead_save', "#$id $stt"); }
    a_flash('ok', 'Saved.'); a_redirect("lead.php?id=$id");
}
$s = db()->prepare("SELECT * FROM leads WHERE id=?"); $s->execute([$id]); $l = $s->fetch();
if (!$l && !isset($_GET['new'])) a_redirect('leads.php');
$new = !$l; $l = $l ?: ['name' => '', 'phone' => '', 'email' => '', 'city' => '', 'tasks' => '', 'message' => '', 'source' => 'call', 'origin' => '', 'status' => 'new', 'value' => 0, 'notes' => '', 'created_at' => '', 'mail_status' => ''];
a_head($new ? 'Add enquiry' : 'Enquiry', 'Enquiries'); ?>
<a href="leads.php" class="sm">&larr; All enquiries</a>
<div class="grid g2 mt">
<div class="card"><?php if ($new): ?><h2>Add an enquiry from a call or WhatsApp</h2><?php else: ?><h2><?= e($l['name']) ?></h2>
<p><a href="tel:<?= e($l['phone']) ?>"><?= e($l['phone']) ?></a><br><?= e($l['email']) ?><br>City: <?= e($l['city']) ?></p><p><b>Jobs:</b> <?= e($l['tasks'] ?: 'none ticked') ?></p><p><b>Message:</b> <?= nl2br(e($l['message'])) ?></p>
<p class="sm muted">Received <?= e($l['created_at']) ?> &middot; form <?= e($l['origin']) ?> &middot; email notice: <?= e($l['mail_status'] ?: 'n/a') ?></p><?php endif; ?></div>
<form method="post" class="card"><?= a_csrf() ?><input type="hidden" name="id" value="<?= $id ?>">
<?php if ($new): ?><label class="f">Name<input type="text" name="name" required></label><label class="f">Phone<input type="text" name="phone"></label><label class="f">Email<input type="email" name="email"></label><label class="f">City<input type="text" name="city"></label><label class="f">Jobs<input type="text" name="tasks"></label><label class="f">Message<textarea name="message" rows="2"></textarea></label><?php endif; ?>
<label class="f">Status<select name="status"><?php foreach (STATUSES as $k => $v): ?><option value="<?= $k ?>" <?= $l['status'] === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></label>
<label class="f">Source<select name="source"><?php foreach (LEAD_SOURCES as $k => $v): ?><option value="<?= $k ?>" <?= $l['source'] === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></label>
<label class="f">Lead value ($)<input type="number" step="0.01" name="value" value="<?= e($l['value']) ?>"></label>
<label class="f">Notes<textarea name="notes" rows="5"><?= e($l['notes']) ?></textarea></label>
<button class="btn b">Save</button></form></div>
<?php a_foot();
