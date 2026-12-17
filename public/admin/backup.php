<?php require __DIR__ . '/_a.php';
if (a_post()) {
    check_csrf(); log_act('backup_download');
    $tmp = tempnam(sys_get_temp_dir(), 'bk'); db()->exec("PRAGMA wal_checkpoint(TRUNCATE)");
    db()->exec("VACUUM INTO " . db()->quote($tmp . '.db'));
    header('Content-Type: application/octet-stream'); header('Content-Disposition: attachment; filename="site-backup-' . date('Ymd-His') . '.db"'); header('Content-Length: ' . filesize($tmp . '.db'));
    readfile($tmp . '.db'); @unlink($tmp . '.db'); @unlink($tmp); exit;
}
a_head('Backup', 'Backup'); ?>
<div class="top"><h1>Backup</h1></div>
<div class="card"><h2>Download the database</h2><p>This file holds all pages, settings, menus, redirects and enquiries. Keep it somewhere safe. It contains customer details.</p><form method="post"><?= a_csrf() ?><button class="btn b">Download backup</button></form>
<p class="muted sm mt">Uploaded pictures are in the <code>public/uploads</code> folder and need to be copied separately.</p></div><?php a_foot();
