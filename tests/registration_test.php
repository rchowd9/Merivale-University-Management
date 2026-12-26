<?php
// Usage: php tests/registration_test.php
// Deletes and rebuilds the merivale_test database on every run.
if (PHP_SAPI !== 'cli') exit;
require __DIR__ . '/../includes/registration.php';
$pdo = new PDO('mysql:host=' . (getenv('DB_HOST') ?: '127.0.0.1'), getenv('DB_USER') ?: 'root', getenv('DB_PASSWORD') ?: '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec('DROP DATABASE IF EXISTS merivale_test; CREATE DATABASE merivale_test');
$pdo->exec('USE merivale_test');
foreach (['schema.sql', 'sampleData.sql'] as $file) {
    $sql = preg_replace('/--.*$/m', '', file_get_contents(__DIR__ . "/../$file"));
    foreach (preg_split('/;\s*\R/', $sql) as $statement) if (trim($statement) !== '') $pdo->exec($statement);
}

$failed = 0;
function check(string $name, string $expected, string $actual): void {
    global $failed;
    $ok = str_contains($actual, $expected);
    if (!$ok) $failed++;
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . ($ok ? '' : " (got: $actual)") . "\n";
}
$now = '2026-12-26 12:00:00';
check('registers', 'You are enrolled', register_section($pdo, 1001, 2, $now));
check('blocks time conflict', 'conflicts', register_section($pdo, 1001, 3, $now));
check('blocks missing prerequisite', 'prerequisites', register_section($pdo, 1001, 4, $now));
check('blocks closed window', 'not open', register_section($pdo, 1001, 1, $now));
check('blocks late drop', 'deadline', drop_section($pdo, 1001, 2, '2027-03-01 00:00:00'));
check('drops', 'dropped', drop_section($pdo, 1001, 2, $now));
$pdo->exec('UPDATE Section SET capacity = 0 WHERE section_ID = 2');
check('waitlists when full', 'waitlist', register_section($pdo, 1001, 2, $now));
$pdo->exec("INSERT INTO Hold (student_ID, reason) VALUES (1001, 'test')");
check('blocks hold', 'hold', register_section($pdo, 1001, 3, $now));
exit($failed ? 1 : 0);
