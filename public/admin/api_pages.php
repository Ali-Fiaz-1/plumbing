<?php require __DIR__ . '/_a.php'; header('Content-Type: application/json');
$o = []; foreach (db()->query("SELECT * FROM pages WHERE status!='trash' AND template!='thanks' ORDER BY path")->fetchAll() as $p) $o[] = ['id' => (int)$p['id'], 'title' => $p['title'], 'path' => page_href($p), 'live' => page_live($p)];
echo json_encode($o);
