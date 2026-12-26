<?php
require __DIR__ . '/common.php';
$rows = $pdo->query("SELECT t.name AS term, d.code, c.course_Number, s.section_Number, c.title, s.capacity, s.status,
        CONCAT(u.first_Name, ' ', u.last_Name) AS instructor,
        (SELECT COUNT(*) FROM Enrollment e WHERE e.section_ID = s.section_ID AND e.status = 'Enrolled') AS taken
    FROM Section s JOIN Term t ON t.term_ID = s.term_ID JOIN Course c ON c.course_ID = s.course_ID
    JOIN Department d ON d.department_ID = c.department_ID LEFT JOIN User u ON u.user_ID = s.faculty_ID
    ORDER BY t.start_Date DESC, d.code, c.course_Number, s.section_Number");
page_start('Master Schedule', 'Admin', 'admin/master-schedule.php', (int) $_SESSION['user_id'], true);
?>
<div class="table-wrap"><table>
    <tr><th>Term</th><th>Course</th><th>Instructor</th><th>Enrolled</th><th>Status</th></tr>
    <?php foreach ($rows as $r): ?>
    <tr><td><?= e($r['term']) ?></td><td><?= e("{$r['code']} {$r['course_Number']}-{$r['section_Number']}: {$r['title']}") ?></td>
        <td><?= e($r['instructor'] ?? 'TBA') ?></td><td><?= e("{$r['taken']} / {$r['capacity']}") ?></td><td><?= e($r['status']) ?></td></tr>
    <?php endforeach; ?>
</table></div>
<?php page_end();
