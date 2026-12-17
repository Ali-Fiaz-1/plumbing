<?php require __DIR__ . '/_a.php';
$q = trim($_GET['q'] ?? ''); $a = trim($_GET['a'] ?? '');
$sql = "SELECT * FROM activity WHERE 1"; $args = [];
if ($q !== '') { $sql .= " AND (detail LIKE ? OR user LIKE ? OR ip LIKE ?)"; array_push($args, "%$q%", "%$q%", "%$q%"); } if ($a !== '') { $sql .= " AND action LIKE ?"; $args[] = "$a%"; }
$s = db()->prepare($sql . " ORDER BY id DESC LIMIT 300"); $s->execute($args); $rows = $s->fetchAll();
a_head('Activity', 'Activity'); ?>
<div class="top"><h1>Activity</h1><form class="sp" style="display:flex;gap:8px;max-width:520px;margin-left:auto"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Search" style="margin:0"><select name="a" style="margin:0;width:auto"><option value="">All</option><?php foreach (['login', 'page', 'media', 'redirect', 'settings', 'lead', 'menu', 'faq', 'seo'] as $x): ?><option <?= $a === $x ? 'selected' : '' ?>><?= $x ?></option><?php endforeach; ?></select><button class="btn g">Filter</button></form></div>
<div class="card tw"><table><tr><th>When</th><th>Who</th><th>IP</th><th>What</th><th>Detail</th></tr><?php foreach ($rows as $r): ?><tr><td class="sm" style="white-space:nowrap"><?= e($r['at']) ?></td><td><?= e($r['user']) ?></td><td class="sm"><?= e($r['ip']) ?></td><td><span class="chip <?= str_contains($r['action'], 'fail') ? 'bad' : '' ?>"><?= e($r['action']) ?></span></td><td class="sm"><?= e($r['detail']) ?></td></tr><?php endforeach; ?></table></div>
<?php a_foot();
