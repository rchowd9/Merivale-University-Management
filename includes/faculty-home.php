<?php $s = $pdo->prepare("SELECT c.title, s.section_Number, t.name FROM Section s JOIN Course c ON c.course_ID = s.course_ID
    JOIN Term t ON t.term_ID = s.term_ID WHERE s.faculty_ID = ? ORDER BY t.start_Date DESC");
$s->execute([(int) $_SESSION['user_id']]); ?>
<h1>Welcome, <?= e($user['first_Name']) ?>!</h1>
<h2>Your sections</h2>
<ul>
<?php foreach ($s as $row): ?><li><?= e($row['name'] . ': ' . $row['title'] . ' (' . $row['section_Number'] . ')') ?></li><?php endforeach; ?>
</ul>
