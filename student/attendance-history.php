<?php
require_once __DIR__ . '/../includes/layout.php';
require_role(['Student', 'Faculty', 'Admin']);
require_once __DIR__ . '/../config/database.php';
header('Cache-Control: no-store, private');
header('X-Robots-Tag: noindex, nofollow');

$role = $_SESSION['user_type'];
$params = [];
$conditions = [];
if ($role === 'Student') {
    $conditions[] = 'a.student_ID = ?';
    $params[] = (int) $_SESSION['user_id'];
} elseif ($role === 'Faculty') {
    require_once __DIR__ . '/../includes/faculty-access.php';
    require_faculty_identity($pdo);
    $conditions[] = 's.faculty_ID = ?';
    $params[] = (int) $_SESSION['user_id'];
} else {
    require_once __DIR__ . '/../includes/admin.php';
    require_admin($pdo);
}

$sql = "SELECT a.attendance_Date, a.status, t.name AS term, d.code, c.course_Number, c.title,
               s.section_Number, u.first_Name, u.last_Name
        FROM Attendance a
        JOIN Section s ON s.section_ID = a.section_ID
        JOIN Term t ON t.term_ID = s.term_ID
        JOIN Course c ON c.course_ID = s.course_ID
        JOIN Department d ON d.department_ID = c.department_ID
        JOIN User u ON u.user_ID = a.student_ID";
if ($conditions) {
    $sql .= ' WHERE ' . implode(' AND ', $conditions);
}
$sql .= ' ORDER BY a.attendance_Date DESC, d.code, c.course_Number, u.last_Name, u.first_Name';
$historyQuery = $pdo->prepare($sql);
$historyQuery->execute($params);
$history = $historyQuery->fetchAll(PDO::FETCH_ASSOC);

page_start('Attendance History', $role, 'student/attendance-history.php', (int) $_SESSION['user_id'], true);
?>
<?php if (!$history): ?>
    <p>No attendance records are available.</p>
<?php else: ?>
<div class="table-wrap"><table>
    <thead><tr>
        <?php if ($role !== 'Student'): ?><th scope="col">Student</th><?php endif; ?>
        <th scope="col">Date</th><th scope="col">Term</th><th scope="col">Course</th><th scope="col">Section</th><th scope="col">Status</th>
    </tr></thead>
    <tbody><?php foreach ($history as $record): ?>
        <tr>
            <?php if ($role !== 'Student'): ?><td><?= e($record['last_Name'] . ', ' . $record['first_Name']) ?></td><?php endif; ?>
            <td><?= e($record['attendance_Date']) ?></td>
            <td><?= e($record['term']) ?></td>
            <td><?= e($record['code'] . ' ' . $record['course_Number'] . ': ' . $record['title']) ?></td>
            <td><?= e($record['section_Number']) ?></td>
            <td><?= e($record['status']) ?></td>
        </tr>
    <?php endforeach; ?></tbody>
</table></div>
<?php endif; ?>
<?php page_end(); ?>
