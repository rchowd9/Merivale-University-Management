<?php
require_once __DIR__ . '/../includes/layout.php';
require_role(['Faculty']);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/faculty-access.php';
require_faculty_identity($pdo);
faculty_readonly();
header('Cache-Control: no-store, private');

// faculty_ID in the query means instructors only ever see their own students.
$rows = $pdo->prepare("SELECT t.name AS term, c.title, s.section_Number, u.first_Name, u.last_Name, l.user_Email
    FROM Section s JOIN Term t ON t.term_ID = s.term_ID JOIN Course c ON c.course_ID = s.course_ID
    LEFT JOIN Enrollment e ON e.section_ID = s.section_ID AND e.status = 'Enrolled'
    LEFT JOIN User u ON u.user_ID = e.student_ID LEFT JOIN Login l ON l.user_ID = u.user_ID
    WHERE s.faculty_ID = ? ORDER BY t.start_Date DESC, c.title, s.section_Number, u.last_Name");
$rows->execute([(int) $_SESSION['user_id']]);
$sections = [];
foreach ($rows as $r) $sections["{$r['term']}: {$r['title']} ({$r['section_Number']})"][] = $r;

page_start('Class Rosters', 'Faculty', 'faculty/roster.php', (int) $_SESSION['user_id'], true);
foreach ($sections as $heading => $students): ?>
    <h2><?= e($heading) ?></h2>
    <ul><?php foreach ($students as $s): ?>
        <li><?= $s['last_Name'] === null ? 'No students enrolled.' : e("{$s['last_Name']}, {$s['first_Name']} ({$s['user_Email']})") ?></li>
    <?php endforeach; ?></ul>
<?php endforeach;
page_end();
