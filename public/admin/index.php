<?php require __DIR__ . '/_a.php';
a_head('Overview', 'Overview');
$q = fn($s) => (int)db()->query($s)->fetchColumn();
$new = $q("SELECT COUNT(*) FROM leads WHERE status='new'"); $old24 = $q("SELECT COUNT(*) FROM leads WHERE status='new' AND created_at<'" . date('Y-m-d H:i:s', strtotime('-24 hours')) . "'");
$leads30 = $q("SELECT COUNT(*) FROM leads WHERE created_at>='" . date('Y-m-d', strtotime('-30 days')) . "'");
$drafts = $q("SELECT COUNT(*) FROM pages WHERE status='draft' AND placeholder=0"); $sched = $q("SELECT COUNT(*) FROM pages WHERE status='scheduled'"); $ph = $q("SELECT COUNT(*) FROM pages WHERE placeholder=1 AND status!='trash'");
$live = $q("SELECT COUNT(*) FROM pages WHERE status='published'");
$nf = $q("SELECT COALESCE(SUM(hits),0) FROM notfound"); $nfu = $q("SELECT COUNT(*) FROM notfound");
$sugs = all_suggestions(); $high = count(array_filter($sugs, fn($s) => $s['prio'] === 'High'));
$score = max(0, 100 - $high * 6 - (count($sugs) - $high) * 2);
$chk = db()->query("SELECT k,done FROM checklist")->fetchAll(PDO::FETCH_KEY_PAIR);
?>
<div class="top"><h1>Overview</h1></div>
<div class="grid g4" style="margin-bottom:18px">
<a class="stat" href="leads.php?status=new" style="color:inherit"><b><?= $new ?></b><span>New enquiries<?= $old24 ? " ($old24 waiting over 24h)" : '' ?></span></a>
<div class="stat"><b><?= $leads30 ?></b><span>Enquiries, last 30 days</span></div>
<div class="stat"><b><?= $live ?></b><span>Live pages</span></div>
<a class="stat" href="suggestions.php" style="color:inherit"><b><?= $score ?></b><span>SEO score (<?= count($sugs) ?> suggestions, <?= $high ?> high)</span></a>
<a class="stat" href="pages.php?status=draft" style="color:inherit"><b><?= $drafts ?></b><span>Drafts</span></a>
<a class="stat" href="pages.php?status=scheduled" style="color:inherit"><b><?= $sched ?></b><span>Scheduled</span></a>
<div class="stat"><b><?= $ph ?></b><span>Placeholder pages (hidden)</span></div>
<a class="stat" href="redirects.php#log" style="color:inherit"><b><?= $nf ?></b><span>404 hits on <?= $nfu ?> addresses</span></a>
</div>
<div class="grid g2">
<div class="card"><h2>Top suggestions</h2>
<?php foreach (array_slice($sugs, 0, 6) as $s): ?><p style="margin:0 0 10px"><span class="chip <?= $s['prio'] === 'High' ? 'bad' : ($s['prio'] === 'Medium' ? 'warn' : '') ?>"><?= e($s['prio']) ?></span> <b><?= e($s['page']) ?></b><br><span class="sm muted"><?= e($s['what']) ?></span> <a class="sm" href="<?= e($s['fix']) ?>">Fix</a></p><?php endforeach;
if (!$sugs) echo '<p class="muted">Nothing to fix right now.</p>'; ?>
<a href="suggestions.php">See all</a></div>
<div class="card"><h2>Launch checklist</h2>
<form method="post" action="checklist.php"><?= a_csrf() ?>
<?php foreach (checklist_items() as $k => $label): ?><label style="display:flex;gap:10px;align-items:center;min-height:36px"><input type="checkbox" name="done[]" value="<?= e($k) ?>" <?= !empty($chk[$k]) ? 'checked' : '' ?>> <?= e($label) ?></label><?php endforeach; ?>
<button class="btn g s mt">Save checklist</button></form></div>
</div>
<?php a_foot();
