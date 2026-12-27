<?php
require_once __DIR__ . '/auth.php';

function page_start(string $title, string $role, string $current, int $userId, bool $showHeading = false): void
{
    $links = ['home.php' => 'Home'];
    if ($role === 'Student') {
        $links['student/register.php'] = 'Registration';
        $links['student/academics.php'] = 'Academics';
        $links['student/courses.php'] = 'Courses';
        $links['student/programs.php'] = 'Programs';
        $links['student/transcript.php'] = 'Transcript & Courses';
        $links['student/attendance-history.php'] = 'Attendance History';
    }
    if ($role === 'Faculty') $links += [
        'faculty/roster.php' => 'Rosters',
        'faculty/attendance.php' => 'Attendance',
        'student/attendance-history.php' => 'Attendance History',
    ];
    if ($role === 'Admin') $links += [
        'admin/create-user.php' => 'Create User',
        'admin/update-user.php' => 'Update User',
        'admin/master-schedule.php' => 'Schedule',
        'student/courses.php' => 'Courses',
        'student/programs.php' => 'Programs',
        'student/attendance-history.php' => 'Attendance History',
    ];
    ?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> | Merivale University</title>
    <link rel="stylesheet" href="<?= e(app_url('assets/css/style.css')) ?>">
</head>
<body>
<header class="topbar">
    <strong>Merivale University</strong>
    <nav>
        <?php foreach ($links as $path => $label): ?>
            <a href="<?= e(app_url($path)) ?>"<?= $path === $current ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
        <a href="<?= e(app_url('logout.php')) ?>">Log out</a>
    </nav>
</header>
<main class="content">
<?php if ($showHeading): ?><h1><?= e($title) ?></h1><?php endif;
}

function page_end(): void { echo '</main></body></html>'; }
