<?php require __DIR__ . '/_a.php';
if (a_post()) {
    if (($_POST['do'] ?? '') === 'dismiss') { db()->prepare("INSERT OR IGNORE INTO dismissed(k,at) VALUES(?,?)")->execute([$_POST['key'] ?? '', now()]); log_act('suggestion_dismiss'); }
    elseif (($_POST['do'] ?? '') === 'reset') { db()->exec("DELETE FROM dismissed"); }
    a_redirect('suggestions.php' . (!empty($_GET['prio']) ? '?prio=' . urlencode($_GET['prio']) : ''));
}
$f = $_GET['prio'] ?? ''; $all = all_suggestions(); $list = $f ? array_values(array_filter($all, fn($s) => $s['prio'] === $f)) : $all;
a_head('Suggestions', 'Suggestions'); ?>
<div class="top"><h1>Suggestions</h1><span class="sp"></span><?php foreach (['' => 'All', 'High' => 'High', 'Medium' => 'Medium', 'Low' => 'Low'] as $k => $v): ?><a class="chip <?= $f === $k ? 'ok' : '' ?>" style="padding:6px 14px" href="?prio=<?= $k ?>"><?= $v ?></a><?php endforeach; ?></div>
<p class="muted">These only advise. Nothing changes until you press Fix and edit it yourself. They are checked every time you open this screen.</p>
<div class="card tw"><table><tr><th>Priority</th><th>Page</th><th>What is wrong</th><th>Why it matters</th><th></th></tr>
<?php foreach ($list as $s): ?><tr><td><span class="chip <?= $s['prio'] === 'High' ? 'bad' : ($s['prio'] === 'Medium' ? 'warn' : '') ?>"><?= e($s['prio']) ?></span></td><td><b><?= e($s['page']) ?></b></td><td><?= e($s['what']) ?></td><td class="sm muted"><?= e($s['why']) ?></td>
<td style="white-space:nowrap"><a class="btn b s" href="<?= e($s['fix']) ?>">Fix</a> <form method="post" style="display:inline"><?= a_csrf() ?><input type="hidden" name="key" value="<?= e($s['key']) ?>"><button class="btn g s" name="do" value="dismiss">Dismiss</button></form></td></tr><?php endforeach; if (!$list) echo '<tr><td colspan="5" class="muted" style="padding:24px;text-align:center">Nothing to fix. Nice.</td></tr>'; ?></table></div>
<form method="post"><?= a_csrf() ?><button class="btn g s" name="do" value="reset">Bring back dismissed suggestions</button></form><?php a_foot();
