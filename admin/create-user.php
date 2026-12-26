<?php
require __DIR__ . '/common.php';
$types = ['Student', 'Faculty', 'Admin', 'StatStaff'];
$departments = $pdo->query('SELECT department_ID, name FROM Department ORDER BY name')->fetchAll();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$first, $last, $email, $type] = [field('first'), field('last'), field('email'), field('type')];
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $department = (int) field('department') ?: null;
    if ($first === '' || $last === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($type, $types, true)
        || strlen($password) < 12 || strlen($password) > 72 || ($type === 'Faculty' && !$department)) {
        $message = 'Fill in every field. Passwords are 12 to 72 characters, and faculty need a department.';
    } else {
        try {
            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO User (first_Name, last_Name, user_Type) VALUES (?,?,?)')->execute([$first, $last, $type]);
            $id = (int) $pdo->lastInsertId();
            $pdo->prepare('INSERT INTO Login (user_ID, user_Email, user_Password, user_Type) VALUES (?,?,?,?)')
                ->execute([$id, $email, password_hash($password, PASSWORD_DEFAULT), $type]);
            if ($type === 'Student' || $type === 'Faculty') {
                $pdo->prepare("INSERT INTO $type (user_ID, department_ID) VALUES (?,?)")->execute([$id, $department]);
            }
            $pdo->commit();
            $message = "Created user $id.";
        } catch (PDOException $error) {
            $pdo->rollBack();
            error_log('Create user failed: ' . $error->getMessage());
            $message = 'Could not create the user. The email may already be in use.';
        }
    }
}
page_start('Create User', 'Admin', 'admin/create-user.php', (int) $_SESSION['user_id'], true);
?>
<p role="status"><?= e($message) ?></p>
<form method="post">
    <?= token_input() ?>
    <label>First name <input name="first" maxlength="80" required></label>
    <label>Last name <input name="last" maxlength="80" required></label>
    <label>Email <input type="email" name="email" maxlength="255" required></label>
    <label>Temporary password <input type="password" name="password" minlength="12" maxlength="72" autocomplete="new-password" required></label>
    <label>Role <select name="type"><?php foreach ($types as $t): ?><option><?= e($t) ?></option><?php endforeach; ?></select></label>
    <label>Department <select name="department"><option value="">None</option>
        <?php foreach ($departments as $d): ?><option value="<?= e($d['department_ID']) ?>"><?= e($d['name']) ?></option><?php endforeach; ?></select></label>
    <button type="submit">Create user</button>
</form>
<?php page_end();
