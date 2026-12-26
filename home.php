<?php

require_once __DIR__ . '/includes/layout.php';

require_role(['Student', 'Admin', 'Faculty', 'StatStaff']);
if(($_SESSION['user_type']??null)==='Student'){header('Cache-Control: no-store, private');header('X-Robots-Tag: noindex, nofollow');if(!in_array($_SERVER['REQUEST_METHOD'],['GET','HEAD'],true)){http_response_code(405);header('Allow: GET, HEAD');exit('Student dashboard is read-only.');}}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$user = one(
    $pdo,
    'SELECT user_ID, first_Name, middle_Name, last_Name FROM User WHERE user_ID = ?',
    [(int) $_SESSION['user_id']]
);

if (!$user) {
    http_response_code(404);
    exit('User information could not be found.');
}

$name = implode(' ', array_filter([
    $user['first_Name'],
    $user['middle_Name'],
    $user['last_Name']
], static fn($part) => $part !== null && $part !== ''));

$isAdmin = $_SESSION['user_type'] === 'Admin';
$isStudent = $_SESSION['user_type'] === 'Student';
$isFaculty = $_SESSION['user_type'] === 'Faculty';
if($_SESSION['user_type']==='StatStaff'){require_once __DIR__.'/includes/statistics-access.php';require_statistics_identity($pdo);header('Cache-Control: no-store, private');if(!in_array($_SERVER['REQUEST_METHOD'],['GET','HEAD'],true)){http_response_code(405);exit('This information is read-only.');}}
if($isFaculty){require_once __DIR__.'/includes/faculty-access.php';require_faculty_identity($pdo);faculty_readonly();}
if ($isStudent || $isFaculty) header('Cache-Control: no-store, private');
if ($isAdmin) {
    require_once __DIR__ . '/includes/admin.php';
    require_admin($pdo);
    header('Cache-Control: no-store');
    $pdo->exec("SET time_zone = '+00:00'");
    $recentUpdates = $pdo->query(
        "SELECT log.user_ID, log.updated_At,
                CONCAT_WS(' ', NULLIF(target.first_Name, ''), NULLIF(target.middle_Name, ''), NULLIF(target.last_Name, '')) AS user_Name,
                CONCAT_WS(' ', NULLIF(editor.first_Name, ''), NULLIF(editor.middle_Name, ''), NULLIF(editor.last_Name, '')) AS admin_Name
         FROM User_Update_Log log
         JOIN User target ON target.user_ID = log.user_ID
         JOIN User editor ON editor.user_ID = log.admin_ID
         ORDER BY log.log_ID DESC LIMIT 5"
    )->fetchAll();
}
$hasDashboard = $isAdmin || $isStudent || $isFaculty;
page_start($hasDashboard ? $_SESSION['user_type'] . ' Dashboard' : $name, $_SESSION['user_type'], 'home.php', (int) $user['user_ID'], !$hasDashboard);