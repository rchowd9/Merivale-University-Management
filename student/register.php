<?php
require_once __DIR__ . '/../includes/layout.php';
require_role(['Student']);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/registration.php';
header('Cache-Control: no-store, private');

$studentId = (int) $_SESSION['user_id'];
$_SESSION['registration_token'] ??= bin2hex(random_bytes(32));
$now = (new DateTimeImmutable('now', new DateTimeZone('America/New_York')))->format('Y-m-d H:i:s');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['form_token'] ?? '';
    $sectionId = filter_input(INPUT_POST, 'section_id', FILTER_VALIDATE_INT);
    $action = $_POST['action'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['registration_token'], $token)
        || !$sectionId || !in_array($action, ['register', 'drop'], true)) {
        $message = 'Please reload the page and try again.';
    } else {
        try {
            $message = $action === 'register'
                ? register_section($pdo, $studentId, $sectionId, $now)
                : drop_section($pdo, $studentId, $sectionId, $now);
        } catch (Throwable $error) {
            error_log('Registration failed: ' . $error);
            $message = 'Registration is temporarily unavailable. Please try again.';
        }
    }
    $_SESSION['registration_message'] = $message;
    header('Location: register.php');
    exit;
}

$message = $_SESSION['registration_message'] ?? '';
unset($_SESSION['registration_message']);

$sections = reg_query($pdo,
    "SELECT s.section_ID, s.section_Number, s.capacity, t.name AS term, d.code, c.course_Number, c.title, c.credits,
            mine.status AS my_status,
            (SELECT COUNT(*) FROM Enrollment e WHERE e.section_ID = s.section_ID AND e.status = 'Enrolled') AS taken,
            (SELECT GROUP_CONCAT(CONCAT(m.day_Of_Week, ' ', TIME_FORMAT(m.start_Time, '%l:%i %p'), ' to ', TIME_FORMAT(m.end_Time, '%l:%i %p'))
                    ORDER BY m.day_Of_Week SEPARATOR ', ') FROM Section_Meeting m WHERE m.section_ID = s.section_ID) AS times
     FROM Section s
     JOIN Term t ON t.term_ID = s.term_ID
     JOIN Course c ON c.course_ID = s.course_ID
     JOIN Department d ON d.department_ID = c.department_ID
     LEFT JOIN Enrollment mine ON mine.section_ID = s.section_ID AND mine.student_ID = ?
     WHERE ? BETWEEN t.registration_Opens AND t.drop_Deadline AND s.status <> 'Cancelled'
     ORDER BY t.start_Date, d.code, c.course_Number, s.section_Number",
    [$studentId, $now])->fetchAll(PDO::FETCH_ASSOC);

page_start('Course Registration', 'Student', 'student/register.php', $studentId, true);
?>
<?php if ($message !== ''): ?><p role="status"><?= e($message) ?></p><?php endif; ?>
<?php if (!$sections): ?><p>No sections are open for registration.</p><?php else: ?>
<div class="table-wrap">
<table>
    <thead><tr><th>Term</th><th>Course</th><th>Times</th><th>Credits</th><th>Seats left</th><th>Status</th><th>Action</th></tr></thead>
    <tbody>
    <?php foreach ($sections as $s):
        $joined = in_array($s['my_status'], ['Enrolled', 'Waitlisted'], true); ?>
        <tr>
            <td><?= e($s['term']) ?></td>
            <td><?= e($s['code'] . ' ' . $s['course_Number'] . '-' . $s['section_Number'] . ': ' . $s['title']) ?></td>
            <td><?= e($s['times'] ?? 'TBA') ?></td>
            <td><?= e($s['credits']) ?></td>
            <td><?= e(max(0, $s['capacity'] - $s['taken'])) ?></td>
            <td><?= e($s['my_status'] ?? '') ?></td>
            <td>
                <?php $buttons = $joined ? ['drop' => 'Drop'] : ['register' => 'Register'];
                if ($s['my_status'] === 'Waitlisted' && $s['taken'] < $s['capacity']) $buttons = ['register' => 'Claim seat'] + $buttons;
                foreach ($buttons as $action => $label): ?>
                    <form method="post" action="register.php">
                        <input type="hidden" name="form_token" value="<?= e($_SESSION['registration_token']) ?>">
                        <input type="hidden" name="section_id" value="<?= e($s['section_ID']) ?>">
                        <button type="submit" name="action" value="<?= e($action) ?>"><?= e($label) ?></button>
                    </form>
                <?php endforeach; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>
<?php page_end();