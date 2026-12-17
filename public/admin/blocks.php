<?php require __DIR__ . '/_a.php';
$defs = ['cta' => ['Call to action band, shown before the footer on pages that have it', ['kicker' => 'Small line', 'title' => 'Heading (use *stars* for italic)', 'btn' => 'Button text']], 'footer' => ['Footer heading and short text', ['title' => 'Footer heading (use *stars* for italic)', 'blurb' => 'Short text under the business name']]];
if (a_post()) {
    $k = $_POST['k'] ?? ''; if (isset($defs[$k])) { $d = []; foreach ($defs[$k][1] as $f => $_) $d[$f] = trim($_POST[$f] ?? ''); db()->prepare("UPDATE blocks SET data=? WHERE k=?")->execute([json_encode($d, JSON_UNESCAPED_UNICODE), $k]); log_act('block_save', $k); a_flash('ok', 'Block saved. It changes on every page that uses it.'); }
    a_redirect('blocks.php');
}
a_head('Blocks', 'Blocks'); ?>
<div class="top"><h1>Blocks</h1></div><p class="muted">Edit once, changes everywhere the block is used.</p>
<?php foreach ($defs as $k => [$label, $fields]): $d = block_get($k); ?><form method="post" class="card"><?= a_csrf() ?><input type="hidden" name="k" value="<?= e($k) ?>"><h2><?= e($label) ?></h2>
<?php foreach ($fields as $f => $fl): ?><label class="f"><?= e($fl) ?><?= $f === 'blurb' ? '<textarea name="' . $f . '" rows="3">' . e($d[$f] ?? '') . '</textarea>' : '<input type="text" name="' . $f . '" value="' . e($d[$f] ?? '') . '">' ?></label><?php endforeach; ?>
<button class="btn b">Save</button></form><?php endforeach; a_foot();
