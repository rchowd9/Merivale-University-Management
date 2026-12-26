<?php
// Usage: php tools/create-admin.php email password
if (PHP_SAPI !== 'cli' || $argc !== 3 || strlen($argv[2]) < 12) exit("Usage: php tools/create-admin.php email password(12+ characters)\n");
require __DIR__ . '/../config/database.php';
$pdo->beginTransaction();
$pdo->exec("INSERT INTO User (first_Name, last_Name, user_Type) VALUES ('System', 'Admin', 'Admin')");
$pdo->prepare("INSERT INTO Login (user_ID, user_Email, user_Password, user_Type) VALUES (?,?,?,'Admin')")
    ->execute([$pdo->lastInsertId(), $argv[1], password_hash($argv[2], PASSWORD_DEFAULT)]);
$pdo->commit();
echo "Admin created.\n";
