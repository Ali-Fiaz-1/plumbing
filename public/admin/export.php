<?php require __DIR__ . '/_a.php';
log_act('leads_export');
header('Content-Type: text/csv'); header('Content-Disposition: attachment; filename="enquiries-' . date('Ymd') . '.csv"');
$o = fopen('php://output', 'w'); fputcsv($o, ['id', 'created', 'name', 'phone', 'email', 'city', 'tasks', 'message', 'source', 'status', 'value', 'notes']);
foreach (db()->query("SELECT id,created_at,name,phone,email,city,tasks,message,source,status,value,notes FROM leads ORDER BY id DESC") as $r) {
    foreach ($r as $k => $v) if (is_string($v) && preg_match('/^[=+\-@\t\r]/', $v)) $r[$k] = "'" . $v;
    fputcsv($o, $r);
}
