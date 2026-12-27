<?php
require_once __DIR__ . '/../includes/layout.php';
require_role(['Student']);
require_once __DIR__ . '/../config/database.php';
header('Cache-Control: no-store, private');

$courses = $pdo->query(
    "SELECT d.code, c.course_Number, c.title, c.description, c.credits,
            (SELECT GROUP_CONCAT(CONCAT(pd.code, ' ', pc.course_Number, ' (min ', p.min_Grade, ')')
                ORDER BY pd.code, pc.course_Number SEPARATOR ', ')
             FROM Course_Prerequisite p
             JOIN Course pc ON pc.course_ID = p.prerequisite_ID
             JOIN Department pd ON pd.department_ID = pc.department_ID
             WHERE p.course_ID = c.course_ID) AS prerequisites,
            (SELECT GROUP_CONCAT(DISTINCT CONCAT(cd.code, ' ', cc.course_Number)
                ORDER BY cd.code, cc.course_Number SEPARATOR ', ')
             FROM Course_Corequisite co
             JOIN Course cc ON cc.course_ID =
                CASE WHEN co.course_ID = c.course_ID THEN co.corequisite_ID ELSE co.course_ID END
             JOIN Department cd ON cd.department_ID = cc.department_ID
             WHERE co.course_ID = c.course_ID OR co.corequisite_ID = c.course_ID) AS corequisites
     FROM Course c
     JOIN Department d ON d.department_ID = c.department_ID
     ORDER BY d.code, c.course_Number"
)->fetchAll(PDO::FETCH_ASSOC);

page_start('Course Catalog', 'Student', 'student/courses.php', (int) $_SESSION['user_id'], true);
?>
<p>Course prerequisites include the minimum required grade. Corequisites must be taken alongside the course.</p>
<?php if (!$courses): ?><p>No courses are currently listed.</p><?php else: ?>
<div class="table-wrap"><table>
    <thead><tr><th scope="col">Course</th><th scope="col">Title</th><th scope="col">Credits</th><th scope="col">Prerequisites</th><th scope="col">Corequisites</th></tr></thead>
    <tbody><?php foreach ($courses as $course): ?>
        <tr>
            <td><?= e($course['code'] . ' ' . $course['course_Number']) ?></td>
            <td><?= e($course['title']) ?></td>
            <td><?= e($course['credits']) ?></td>
            <td><?= e($course['prerequisites'] ?? 'None') ?></td>
            <td><?= e($course['corequisites'] ?? 'None') ?></td>
        </tr>
    <?php endforeach; ?></tbody>
</table></div>
<?php endif; ?>
<?php page_end(); ?>
