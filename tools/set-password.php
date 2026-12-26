<?php
// Usage: php tools/set-password.php email password
if (PHP_SAPI !== 'cli' || $argc !== 3) exit("Usage: php tools/set-password.php email password\n");
require __DIR__ . '/../config/database.php';
$s = $pdo->prepare('UPDATE Login SET user_Password = ?, lock_var = 0, no_Of_Tries = 0 WHERE user_Email = ?');
$s->execute([password_hash($argv[2], PASSWORD_DEFAULT), $argv[1]]);
echo $s->rowCount() ? "Password set.\n" : "No account with that email.\n";
