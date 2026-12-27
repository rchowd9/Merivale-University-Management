<?php
require_once __DIR__ . '/../includes/layout.php';
require_role(['Student', 'Faculty', 'Admin']);
require_once __DIR__ . '/../config/database.php';
if ($_SESSION['user_type'] === 'Faculty') {
    require_once __DIR__ . '/../includes/faculty-access.php';
    require_faculty_identity($pdo);
}
header('Cache-Control: no-store, private');
$role = $_SESSION['user_type'];

$programs = $pdo->query(
    'SELECT d.code, d.name, COUNT(c.course_ID) AS course_count
     FROM Department d
     LEFT JOIN Course c ON c.department_ID = d.department_ID
     GROUP BY d.department_ID, d.code, d.name
     ORDER BY d.name'
)->fetchAll(PDO::FETCH_ASSOC);

page_start('Programs', $role, 'student/programs.php', (int) $_SESSION['user_id'], true);
?>
<p>Programs are represented by academic departments in the current catalog.</p>
<?php if (!$programs): ?><p>No programs are currently listed.</p><?php else: ?>
<div class="table-wrap"><table>
    <thead><tr><th scope="col">Program</th><th scope="col">Department</th><th scope="col">Courses</th></tr></thead>
    <tbody><?php foreach ($programs as $program): ?>
        <tr>
            <td><?= e($program['name']) ?></td>
            <td><?= e($program['code']) ?></td>
            <td><?= e($program['course_count']) ?></td>
        </tr>
    <?php endforeach; ?></tbody>
</table></div>
<?php endif; ?>
<?php page_end(); ?>
