<?php require __DIR__ . '/_a.php'; header('Content-Type: application/json');
echo json_encode(db()->query("SELECT id,path,alt,decorative,w,h FROM media ORDER BY id DESC")->fetchAll());
