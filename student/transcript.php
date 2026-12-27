<?php
require_once __DIR__ . '/../includes/layout.php';
require_role(['Student']);
require_once __DIR__ . '/../config/database.php';
header('Cache-Control: no-store, private');

$studentId = (int) $_SESSION['user_id'];

$currentCourses = $pdo->prepare(
    "SELECT t.name AS term, d.code, c.course_Number, c.title, s.section_Number, c.credits
     FROM Enrollment e
     JOIN Section s ON s.section_ID = e.section_ID
     JOIN Term t ON t.term_ID = s.term_ID
     JOIN Course c ON c.course_ID = s.course_ID
     JOIN Department d ON d.department_ID = c.department_ID
     WHERE e.student_ID = ? AND e.status = 'Enrolled'
     ORDER BY t.start_Date, d.code, c.course_Number, s.section_Number"
);
$currentCourses->execute([$studentId]);

$completedCourses = $pdo->prepare(
    "SELECT t.name AS term, d.code, c.course_Number, c.title, s.section_Number, c.credits, e.grade
     FROM Enrollment e
     JOIN Section s ON s.section_ID = e.section_ID
     JOIN Term t ON t.term_ID = s.term_ID
     JOIN Course c ON c.course_ID = s.course_ID
     JOIN Department d ON d.department_ID = c.department_ID
     WHERE e.student_ID = ? AND e.status = 'Completed'
     ORDER BY t.start_Date, d.code, c.course_Number, s.section_Number"
);
$completedCourses->execute([$studentId]);

page_start('Transcript & Courses', 'Student', 'student/transcript.php', $studentId, true);
?>
<h2>Courses You Are Taking</h2>
<?php $current = $currentCourses->fetchAll(PDO::FETCH_ASSOC); ?>
<?php if (!$current): ?><p>You are not currently enrolled in any courses.</p><?php else: ?>
<div class="table-wrap">
<table>
    <thead><tr><th>Term</th><th>Course</th><th>Section</th><th>Credits</th></tr></thead>
    <tbody>
    <?php foreach ($current as $course): ?>
        <tr>
            <td><?= e($course['term']) ?></td>
            <td><?= e($course['code'] . ' ' . $course['course_Number'] . ': ' . $course['title']) ?></td>
            <td><?= e($course['section_Number']) ?></td>
            <td><?= e($course['credits']) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>

<h2>Completed Courses</h2>
<?php $completed = $completedCourses->fetchAll(PDO::FETCH_ASSOC); ?>
<?php if (!$completed): ?><p>No completed courses are listed on your transcript.</p><?php else: ?>
<div class="table-wrap">
<table>
    <thead><tr><th>Term</th><th>Course</th><th>Section</th><th>Credits</th><th>Grade</th></tr></thead>
    <tbody>
    <?php foreach ($completed as $course): ?>
        <tr>
            <td><?= e($course['term']) ?></td>
            <td><?= e($course['code'] . ' ' . $course['course_Number'] . ': ' . $course['title']) ?></td>
            <td><?= e($course['section_Number']) ?></td>
            <td><?= e($course['credits']) ?></td>
            <td><?= e($course['grade'] ?? '-') ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>
<?php page_end(); ?>
