<h1>Welcome, <?= e($user['first_Name']) ?>!</h1>
<p><a href="<?= e(app_url('student/register.php')) ?>">Register for or drop classes</a></p>
<p><a href="<?= e(app_url('student/transcript.php')) ?>">View transcript and current courses</a></p>
<h2>Academics</h2>
<ul>
    <li><a href="<?= e(app_url('student/academics.php?action=declare&type=major')) ?>">Declare Major</a></li>
    <li><a href="<?= e(app_url('student/academics.php?action=update&type=major')) ?>">Update Major</a></li>
    <li><a href="<?= e(app_url('student/academics.php?action=declare&type=minor')) ?>">Declare Minor</a></li>
    <li><a href="<?= e(app_url('student/academics.php?action=update&type=minor')) ?>">Update Minor</a></li>
</ul>
