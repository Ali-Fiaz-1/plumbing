<?php
// Create or replace the single admin account (also the way to reset a lost password).
//   php bin/set_admin.php                 asks for username and password, writes to the site database
//   php bin/set_admin.php --sql           asks the same, then only PRINTS SQL (for phpMyAdmin style tools)
// The password is never stored in plain text and never written to any file.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../inc/bootstrap.php';
function ask(string $q, bool $hide = false): string {
    echo $q;
    if ($hide && DIRECTORY_SEPARATOR === '\\') { // Windows: hidden input through PowerShell
        $v = shell_exec('powershell -NoProfile -Command "$s=Read-Host -AsSecureString;[Runtime.InteropServices.Marshal]::PtrToStringAuto([Runtime.InteropServices.Marshal]::SecureStringToBSTR($s))"');
        echo "\n"; return trim((string)$v);
    }
    if ($hide) system('stty -echo');
    $v = trim((string)fgets(STDIN));
    if ($hide) { system('stty echo'); echo "\n"; }
    return $v;
}
$user = ask('Admin username: ');
if (!preg_match('/^[A-Za-z0-9._@-]{3,60}$/', $user)) { fwrite(STDERR, "Username must be 3 to 60 letters, numbers or . _ @ -\n"); exit(1); }
$pw = ask('Password (min 12 characters): ', true);
$pw2 = ask('Repeat password: ', true);
if ($pw !== $pw2) { fwrite(STDERR, "Passwords do not match.\n"); exit(1); }
if (strlen($pw) < 12) { fwrite(STDERR, "Password must be at least 12 characters.\n"); exit(1); }
$hash = password_hash($pw, defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT);
if (in_array('--sql', $argv, true)) {
    echo "\nRun this in your database tool:\n\nDELETE FROM users;\nINSERT INTO users(id,username,hash) VALUES(1," . db()->quote($user) . "," . db()->quote($hash) . ");\n";
    exit(0);
}
db()->exec('DELETE FROM users');
db()->prepare('INSERT INTO users(id,username,hash) VALUES(1,?,?)')->execute([$user, $hash]);
db()->exec('DELETE FROM login_attempts');
db()->prepare("INSERT INTO activity(at,user,ip,action,detail) VALUES(?,?,?,?,?)")->execute([date('Y-m-d H:i:s'), $user, 'cli', 'admin_set', 'Admin account created or replaced from the command line']);
echo "Done. Sign in at /admin/ as $user\n";
