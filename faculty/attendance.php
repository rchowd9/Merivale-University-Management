<?php
require_once __DIR__ . '/../includes/layout.php';
require_role(['Faculty']);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/faculty-access.php';
require_faculty_identity($pdo);
header('Cache-Control: no-store, private');

$facultyId = (int) $_SESSION['user_id'];
$_SESSION['attendance_token'] ??= bin2hex(random_bytes(32));
$today = (new DateTimeImmutable('today', new DateTimeZone('America/New_York')))->format('Y-m-d');
$sectionValue = $_POST['section_id'] ?? $_GET['section_id'] ?? '';
$sectionId = is_scalar($sectionValue) ? filter_var($sectionValue, FILTER_VALIDATE_INT) : false;
$sectionRequested = array_key_exists('section_id', $_POST) || array_key_exists('section_id', $_GET);
$dateValue = $_POST['attendance_date'] ?? $_GET['attendance_date'] ?? $today;
$dateValue = is_string($dateValue) ? $dateValue : '';
$selectedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $dateValue);
$dateFormatIsValid = $selectedDate instanceof DateTimeImmutable
    && $selectedDate->format('Y-m-d') === $dateValue;
$dateIsValid = false;
$message = '';

$sectionQuery = $pdo->prepare(
    "SELECT s.section_ID, s.section_Number, c.course_Number, c.title, t.name AS term,
            t.start_Date, t.end_Date
     FROM Section s
     JOIN Course c ON c.course_ID = s.course_ID
     JOIN Term t ON t.term_ID = s.term_ID
     WHERE s.faculty_ID = ? AND s.status <> 'Cancelled'
     ORDER BY t.start_Date DESC, c.course_Number, s.section_Number"
);
$sectionQuery->execute([$facultyId]);
$sections = $sectionQuery->fetchAll(PDO::FETCH_ASSOC);
$selectedSection = false;
foreach ($sections as $section) {
    if ($sectionId !== false && (int) $section['section_ID'] === (int) $sectionId) {
        $selectedSection = $section;
        break;
    }
}
if ($selectedSection === false && $sections && !$sectionRequested) {
    $selectedSection = $sections[0];
    $sectionId = (int) $selectedSection['section_ID'];
} elseif ($sectionRequested && $selectedSection === false) {
    $message = 'Select one of your assigned sections.';
}

$students = [];
if ($selectedSection !== false && $dateFormatIsValid) {
    $validWeekday = $pdo->prepare(
        'SELECT 1 FROM Section_Meeting WHERE section_ID = ? AND day_Of_Week = ? LIMIT 1'
    );
    $validWeekday->execute([$sectionId, $selectedDate->format('D')]);
    $dateIsValid = $dateValue <= $today
        && $dateValue >= $selectedSection['start_Date']
        && $dateValue <= $selectedSection['end_Date']
        && (bool) $validWeekday->fetchColumn();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['form_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['attendance_token'], $token)) {
        $message = 'Please reload the page and try again.';
    } elseif ($selectedSection === false) {
        $message = 'Select one of your assigned sections.';
    } elseif (!$dateIsValid) {
        $message = 'Choose a scheduled class date within the term that is not in the future.';
    } else {
        $rosterQuery = $pdo->prepare(
            "SELECT e.student_ID, u.first_Name, u.last_Name
             FROM Enrollment e JOIN User u ON u.user_ID = e.student_ID
             WHERE e.section_ID = ? AND e.status = 'Enrolled'
             ORDER BY u.last_Name, u.first_Name, e.student_ID"
        );
        $rosterQuery->execute([$sectionId]);
        $roster = $rosterQuery->fetchAll(PDO::FETCH_ASSOC);
        $submitted = $_POST['status'] ?? null;
        $allowedStatuses = ['Present', 'Absent', 'Excused'];
        $validSubmission = is_array($submitted) && count($submitted) === count($roster);
        foreach ($roster as $student) {
            $studentKey = (string) $student['student_ID'];
            if (!is_array($submitted)
                || !isset($submitted[$studentKey])
                || !is_string($submitted[$studentKey])
                || !in_array($submitted[$studentKey], $allowedStatuses, true)) {
                $validSubmission = false;
                break;
            }
        }

        if (!$validSubmission) {
            $message = 'Select an attendance status for every enrolled student.';
        } else {
            try {
                $pdo->beginTransaction();
                $save = $pdo->prepare(
                    'INSERT INTO Attendance (student_ID, section_ID, attendance_Date, status, marked_by)
                     VALUES (?, ?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE status = VALUES(status), marked_by = VALUES(marked_by), marked_At = CURRENT_TIMESTAMP'
                );
                foreach ($roster as $student) {
                    $studentKey = (string) $student['student_ID'];
                    $save->execute([
                        (int) $student['student_ID'],
                        (int) $sectionId,
                        $dateValue,
                        $submitted[$studentKey],
                        $facultyId,
                    ]);
                }
                $pdo->commit();
                $message = 'Attendance saved.';
            } catch (Throwable $error) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $error;
            }
        }
    }
}

if ($selectedSection !== false && $dateIsValid) {
    $studentQuery = $pdo->prepare(
        "SELECT e.student_ID, u.first_Name, u.last_Name, a.status
         FROM Enrollment e
         JOIN User u ON u.user_ID = e.student_ID
         LEFT JOIN Attendance a
           ON a.student_ID = e.student_ID AND a.section_ID = e.section_ID AND a.attendance_Date = ?
         WHERE e.section_ID = ? AND e.status = 'Enrolled'
         ORDER BY u.last_Name, u.first_Name, e.student_ID"
    );
    $studentQuery->execute([$dateValue, $sectionId]);
    $students = $studentQuery->fetchAll(PDO::FETCH_ASSOC);
}

page_start('Take Attendance', 'Faculty', 'faculty/attendance.php', $facultyId, true);
?>
<?php if ($message !== ''): ?><p role="status"><?= e($message) ?></p><?php endif; ?>
<?php if (!$sections): ?>
    <p>No active sections are assigned to you.</p>
<?php else: ?>
<form method="get" action="attendance.php">
    <label for="section_id">Section</label>
    <select id="section_id" name="section_id" required>
        <?php foreach ($sections as $section): ?>
            <option value="<?= (int) $section['section_ID'] ?>"<?= (int) $section['section_ID'] === (int) $sectionId ? ' selected' : '' ?>>
                <?= e($section['term'] . ' - ' . $section['course_Number'] . ' ' . $section['title'] . ' (' . $section['section_Number'] . ')') ?>
            </option>
        <?php endforeach; ?>
    </select>
    <label for="attendance_date">Class date</label>
    <input id="attendance_date" name="attendance_date" type="date" value="<?= e($dateValue) ?>" required>
    <button type="submit">Load roster</button>
</form>
<?php if (!$dateIsValid): ?>
    <p>Choose a scheduled class date within the term that is not in the future.</p>
<?php elseif (!$students): ?>
    <p>No enrolled students are listed for this section.</p>
<?php else: ?>
<form method="post" action="attendance.php">
    <input type="hidden" name="section_id" value="<?= (int) $sectionId ?>">
    <input type="hidden" name="attendance_date" value="<?= e($dateValue) ?>">
    <input type="hidden" name="form_token" value="<?= e($_SESSION['attendance_token']) ?>">
    <div class="table-wrap"><table>
        <thead><tr><th scope="col">Student</th><th scope="col">Attendance</th></tr></thead>
        <tbody><?php foreach ($students as $student): ?>
            <tr>
                <td><?= e($student['last_Name'] . ', ' . $student['first_Name']) ?></td>
                <td>
                    <label class="sr-only" for="status-<?= (int) $student['student_ID'] ?>">Attendance for <?= e($student['first_Name'] . ' ' . $student['last_Name']) ?></label>
                    <select id="status-<?= (int) $student['student_ID'] ?>" name="status[<?= (int) $student['student_ID'] ?>]" required>
                        <option value="">Select status</option>
                        <?php foreach (['Present', 'Absent', 'Excused'] as $status): ?>
                            <option value="<?= e($status) ?>"<?= $student['status'] === $status ? ' selected' : '' ?>><?= e($status) ?></option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>
        <?php endforeach; ?></tbody>
    </table></div>
    <button type="submit">Save attendance</button>
</form>
<?php endif; ?>
<?php endif; ?>
<?php page_end(); ?>
