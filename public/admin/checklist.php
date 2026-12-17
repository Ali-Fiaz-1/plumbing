<?php require __DIR__ . '/_a.php';
if (a_post()) {
    $done = (array)($_POST['done'] ?? []);
    foreach (array_keys(checklist_items()) as $k) db()->prepare("INSERT INTO checklist(k,done) VALUES(?,?) ON CONFLICT(k) DO UPDATE SET done=excluded.done")->execute([$k, in_array($k, $done) ? 1 : 0]);
    log_act('checklist'); a_flash('ok', 'Checklist saved.');
}
a_redirect('index.php');
