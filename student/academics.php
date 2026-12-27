<?php
require_once __DIR__ . '/../includes/layout.php';
require_role(['Student']);
require_once __DIR__ . '/../config/database.php';

$studentId = (int) $_SESSION['user_id'];
$_SESSION['academics_token'] ??= bin2hex(random_bytes(32));

$pdo->exec(
    'CREATE TABLE IF NOT EXISTS Student_Minor (
        student_ID INT UNSIGNED PRIMARY KEY,
        department_ID INT UNSIGNED NOT NULL,
        FOREIGN KEY (student_ID) REFERENCES Student (user_ID),
        FOREIGN KEY (department_ID) REFERENCES Department (department_ID)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
);

$type = $_GET['type'] ?? 'major';
$action = $_GET['action'] ?? 'declare';
$type = in_array($type, ['major', 'minor'], true) ? $type : 'major';
$action = in_array($action, ['declare', 'update'], true) ? $action : 'declare';
$message = '';

$student = $pdo->prepare('SELECT department_ID FROM Student WHERE user_ID = ?');
$student->execute([$studentId]);
$majorId = (int) ($student->fetchColumn() ?: 0);

$minor = $pdo->prepare('SELECT department_ID FROM Student_Minor WHERE student_ID = ?');
$minor->execute([$studentId]);
$minorId = (int) ($minor->fetchColumn() ?: 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['form_token'] ?? '';
    $postType = $_POST['program_type'] ?? '';
    $departmentId = filter_input(INPUT_POST, 'department_id', FILTER_VALIDATE_INT);

    if (!is_string($token) || !hash_equals($_SESSION['academics_token'], $token)) {
        $message = 'Please reload the page and try again.';
    } elseif (!in_array($postType, ['major', 'minor'], true) || !$departmentId) {
        $message = 'Select a valid department.';
    } else {
        $department = $pdo->prepare('SELECT department_ID FROM Department WHERE department_ID = ?');
        $department->execute([$departmentId]);
        if (!$department->fetchColumn()) {
            $message = 'Select a valid department.';
        } elseif ($postType === 'major' && $departmentId === $minorId) {
            $message = 'A department cannot be both your major and minor.';
        } elseif ($postType === 'minor' && $departmentId === $majorId) {
            $message = 'A department cannot be both your major and minor.';
        } else {
            if ($postType === 'major') {
                $pdo->prepare('UPDATE Student SET department_ID = ? WHERE user_ID = ?')
                    ->execute([$departmentId, $studentId]);
                $majorId = $departmentId;
                $message = 'Major saved.';
            } else {
                $pdo->prepare(
                    'INSERT INTO Student_Minor (student_ID, department_ID) VALUES (?, ?)
                     ON DUPLICATE KEY UPDATE department_ID = VALUES(department_ID)'
                )->execute([$studentId, $departmentId]);
                $minorId = $departmentId;
                $message = 'Minor saved.';
            }
        }
    }
}

$departments = $pdo->query('SELECT department_ID, code, name FROM Department ORDER BY name')
    ->fetchAll(PDO::FETCH_ASSOC);
$currentId = $type === 'major' ? $majorId : $minorId;
$title = ucfirst($action) . ' ' . ucfirst($type);

page_start('Academics', 'Student', 'student/academics.php', $studentId, true);
?>
<?php if ($message !== ''): ?><p role="status"><?= e($message) ?></p><?php endif; ?>
<h2><?= e($title) ?></h2>
<form method="post" action="academics.php">
    <input type="hidden" name="form_token" value="<?= e($_SESSION['academics_token']) ?>">
    <input type="hidden" name="program_type" value="<?= e($type) ?>">
    <label for="department_id"><?= e(ucfirst($type)) ?></label>
    <select id="department_id" name="department_id" required>
        <option value="">Select a department</option>
        <?php foreach ($departments as $department):
            $departmentId = (int) $department['department_ID']; ?>
            <option value="<?= $departmentId ?>"<?= $currentId === $departmentId ? ' selected' : '' ?>>
                <?= e($department['code'] . ' - ' . $department['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <button type="submit"><?= e($action === 'declare' ? 'Declare ' : 'Update ') . ucfirst($type) ?></button>
</form>
<?php page_end(); ?>
