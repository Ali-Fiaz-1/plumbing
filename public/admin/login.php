<?php $NO_AUTH = true; require __DIR__ . '/_a.php';
header('Cache-Control: no-store');
if (is_admin()) a_redirect('index.php');
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $u = trim((string)($_POST['username'] ?? ''));
    if (login_locked($u)) $err = 'Too many attempts. Please wait 15 minutes and try again.';
    elseif (login_attempt($u, (string)($_POST['password'] ?? ''))) a_redirect('index.php');
    else $err = 'Wrong username or password.';
}
?><!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Sign in</title><link rel="stylesheet" href="../assets/admin.css"></head><body>
<div class="login"><div class="card"><h1 style="margin:0 0 18px;font-size:20px">Sign in</h1>
<?php if ($err): ?><div class="flash err" role="alert"><?= e($err) ?></div><?php endif; ?>
<form method="post" autocomplete="off"><?= a_csrf() ?>
<label class="f" for="u">Username<input id="u" type="text" name="username" required autofocus autocomplete="username"></label>
<label class="f" for="p">Password<input id="p" type="password" name="password" required autocomplete="current-password"></label>
<button class="btn b" style="width:100%;justify-content:center">Sign in</button></form></div></div></body></html>
