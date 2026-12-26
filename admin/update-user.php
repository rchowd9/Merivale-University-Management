<?php
require __DIR__ . '/common.php';
$pdo->exec("SET time_zone = '+00:00'");
$id = (int) ($_GET['user_id'] ?? 0);
$message = '';
$load = $pdo->prepare('SELECT u.user_ID, u.first_Name, u.last_Name, l.user_Email, l.lock_var FROM User u JOIN Login l ON l.user_ID = u.user_ID WHERE u.user_ID = ?');
$load->execute([$id]);
$user = $load->fetch();

if ($user && $_SERVER['REQUEST_METHOD'] === 'POST') {
    [$first, $last, $email] = [field('first'), field('last'), field('email')];
    if ($first === '' || $last === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Enter a first name, last name and valid email.';
    } else {
        try {
            $pdo->beginTransaction();
            $pdo->prepare('UPDATE User SET first_Name = ?, last_Name = ? WHERE user_ID = ?')->execute([$first, $last, $id]);
            $pdo->prepare('UPDATE Login SET user_Email = ? WHERE user_ID = ?')->execute([$email, $id]);
            if (isset($_POST['unlock'])) $pdo->prepare('UPDATE Login SET lock_var = 0, no_Of_Tries = 0 WHERE user_ID = ?')->execute([$id]);
            $pdo->prepare('INSERT INTO User_Update_Log (user_ID, admin_ID) VALUES (?,?)')->execute([$id, (int) $_SESSION['user_id']]);
            $pdo->commit();
            $message = 'Saved.';
            $load->execute([$id]);
            $user = $load->fetch();
        } catch (PDOException $error) {
            $pdo->rollBack();
            error_log('Update user failed: ' . $error->getMessage());
            $message = 'Could not save. The email may already be in use.';
        }
    }
}
page_start('Update User Information', 'Admin', 'admin/update-user.php', (int) $_SESSION['user_id'], true);
if (!$user):
    $all = $pdo->query('SELECT u.user_ID, u.first_Name, u.last_Name, u.user_Type FROM User u ORDER BY u.last_Name, u.first_Name'); ?>
    <ul><?php foreach ($all as $row): ?>
        <li><a href="update-user.php?user_id=<?= (int) $row['user_ID'] ?>"><?= e($row['last_Name'] . ', ' . $row['first_Name'] . ' (' . $row['user_Type'] . ')') ?></a></li>
    <?php endforeach; ?></ul>
<?php else:
    $history = $pdo->prepare('SELECT l.updated_At, a.first_Name, a.last_Name FROM User_Update_Log l JOIN User a ON a.user_ID = l.admin_ID WHERE l.user_ID = ? ORDER BY l.log_ID DESC');
    $history->execute([$id]); ?>
    <p role="status"><?= e($message) ?></p>
    <form method="post" action="update-user.php?user_id=<?= $id ?>">
        <?= token_input() ?>
        <label>First name <input name="first" value="<?= e($user['first_Name']) ?>" required></label>
        <label>Last name <input name="last" value="<?= e($user['last_Name']) ?>" required></label>
        <label>Email <input type="email" name="email" value="<?= e($user['user_Email']) ?>" required></label>
        <?php if ($user['lock_var']): ?><label><input type="checkbox" name="unlock"> Unlock account</label><?php endif; ?>
        <button type="submit">Save</button>
    </form>
    <h2 id="update-history">Update history</h2>
    <ul><?php foreach ($history as $h): ?><li><?= e($h['updated_At'] . ' UTC by ' . $h['first_Name'] . ' ' . $h['last_Name']) ?></li><?php endforeach; ?></ul>
<?php endif;
page_end();
