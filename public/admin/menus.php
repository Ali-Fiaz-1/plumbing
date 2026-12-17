<?php require __DIR__ . '/_a.php';
if (a_post()) {
    $do = $_POST['do'] ?? ''; $mid = (int)($_POST['mid'] ?? 0);
    if ($do === 'delete' && $mid) { db()->prepare("DELETE FROM menus WHERE id=?")->execute([$mid]); log_act('menu_delete', "#$mid"); }
    elseif ($do === 'save') {
        $label = trim($_POST['label'] ?? ''); $pid = (int)($_POST['page_id'] ?? 0); $url = trim($_POST['url'] ?? ''); $loc = ($_POST['location'] ?? '') === 'footer' ? 'footer' : 'header';
        if ($label === '' || (!$pid && $url === '')) a_flash('err', 'A label and either a page or an address are needed.');
        elseif ($url !== '' && !$pid && !preg_match('#^(https?://|mailto:|tel:|/|\#)#', $url) && !preg_match('#^[a-z0-9._/-]+(\#[\w-]+)?$#i', $url)) a_flash('err', 'That address does not look right.');
        else {
            $col = trim($_POST['col'] ?? '');
            if ($mid) db()->prepare("UPDATE menus SET label=?,page_id=?,url=?,sort=?,location=?,col=? WHERE id=?")->execute([$label, $pid ?: null, $pid ? '' : $url, (int)$_POST['sort'], $loc, $loc === 'footer' ? ($col ?: 'Explore') : '', $mid]);
            else db()->prepare("INSERT INTO menus(location,label,page_id,url,sort,col) VALUES(?,?,?,?,?,?)")->execute([$loc, $label, $pid ?: null, $pid ? '' : $url, (int)$_POST['sort'], $loc === 'footer' ? ($col ?: 'Explore') : '']);
            log_act('menu_save', $label); a_flash('ok', 'Menu saved.');
        }
    }
    a_redirect('menus.php');
}
$pages = db()->query("SELECT id,title,path FROM pages WHERE status!='trash' AND template!='thanks' ORDER BY system DESC,path")->fetchAll();
a_head('Menus', 'Menus'); ?>
<div class="top"><h1>Menus</h1></div><p class="muted">Menu items point at pages by id, so they keep working if you change a page address. Items for pages that are not published are hidden automatically.</p>
<?php foreach (['header' => 'Header menu', 'footer' => 'Footer columns'] as $loc => $lab): $items = db()->query("SELECT * FROM menus WHERE location='$loc' ORDER BY sort,id")->fetchAll(); $items[] = ['id' => 0, 'label' => '', 'page_id' => null, 'url' => '', 'sort' => count($items) + 1, 'col' => 'Explore']; ?>
<div class="card"><h2><?= $lab ?></h2><div class="tw"><table><tr><th>Label</th><th>Page</th><th>or address</th><th>Order</th><?php if ($loc === 'footer'): ?><th>Column</th><?php endif; ?><th></th></tr>
<?php foreach ($items as $m): $F = 'form="mf' . $m['id'] . $loc . '"'; ?><tr>
<td><form method="post" id="mf<?= $m['id'] . $loc ?>"><?= a_csrf() ?><input type="hidden" name="mid" value="<?= $m['id'] ?>"><input type="hidden" name="location" value="<?= $loc ?>"></form><input <?= $F ?> type="text" name="label" value="<?= e($m['label']) ?>" placeholder="New item" style="margin:0" aria-label="Label"></td>
<td><select <?= $F ?> name="page_id" style="margin:0" aria-label="Page"><option value="0">(none)</option><?php foreach ($pages as $p): ?><option value="<?= $p['id'] ?>" <?= (int)$m['page_id'] === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['title']) ?></option><?php endforeach; ?></select></td>
<td><input <?= $F ?> type="text" name="url" value="<?= e($m['url']) ?>" style="margin:0" placeholder="/#faq or https://" aria-label="Address"></td>
<td style="width:80px"><input <?= $F ?> type="number" name="sort" value="<?= (int)$m['sort'] ?>" style="margin:0" aria-label="Order"></td>
<?php if ($loc === 'footer'): ?><td><input <?= $F ?> type="text" name="col" value="<?= e($m['col']) ?>" style="margin:0" aria-label="Column"></td><?php endif; ?>
<td style="white-space:nowrap"><button <?= $F ?> class="btn g s" name="do" value="save"><?= $m['id'] ? 'Save' : 'Add' ?></button><?php if ($m['id']): ?> <button <?= $F ?> class="btn g s" name="do" value="delete" onclick="return confirm('Remove this item?')">Remove</button><?php endif; ?></td></tr><?php endforeach; ?></table></div></div>
<?php endforeach; a_foot();
