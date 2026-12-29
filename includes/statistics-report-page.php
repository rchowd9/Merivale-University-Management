<?php
require_once __DIR__ . '/statistics-page.php';
require_once __DIR__ . '/statistics-reports.php';

statistics_readonly();
$error = '';
$data = null;
$terms = [];
$selectedTerm = null;
$minimumGroupSize = null;

try {
    $filters = statistics_get(['semester_id']);
    $service = new StatisticsReports($pdo);
    $minimumGroupSize = $service->minimumGroupSize();
    if ($reportMode === 'users') {
        $data = $service->userCounts();
        $title = 'User Statistics';
    } elseif ($reportMode === 'summary') {
        $terms = $service->terms();
        $selectedTerm = isset($filters['semester_id']) && $filters['semester_id'] !== ''
            ? StatisticsReports::id($filters['semester_id'])
            : null;
        $data = $service->summaries($selectedTerm);
        $title = 'Enrollment Summary';
    } else {
        throw new InvalidArgumentException('Choose a valid report.');
    }
} catch (Throwable $failure) {
    $error = statistics_error($failure);
    $title = 'Statistics Report';
}

statistics_page_start($title, 'statistics/' . ($reportMode === 'users' ? 'users.php' : 'summaries.php'));
?>
<?php if ($error !== ''): ?><p role="alert"><?=e($error)?></p><?php endif; ?>
<?php if ($reportMode === 'users' && is_array($data)): ?>
    <p>Counts below <?=e($minimumGroupSize)?> are withheld to protect privacy.</p>
    <table>
        <caption>Users by account role</caption>
        <thead><tr><th scope="col">Role</th><th scope="col">Users</th></tr></thead>
        <tbody>
        <?php foreach ($data['rows'] as $row): ?>
            <tr><th scope="row"><?=e($row['role'])?></th><td><?=e($row['total'])?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php if ($data['suppressed']): ?><p>One or more small groups were withheld.</p><?php endif; ?>
<?php elseif ($reportMode === 'summary' && is_array($data)): ?>
    <form method="get">
        <label for="stat-term">Semester</label>
        <select name="semester_id" id="stat-term">
            <option value="">All semesters</option>
            <?php foreach ($terms as $term): ?>
                <option value="<?=e($term['semester_ID'])?>"<?=$selectedTerm === (int)$term['semester_ID'] ? ' selected' : ''?>>
                    <?=e($term['semester_Name'])?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit">View Summary</button>
    </form>
    <table>
        <caption>Enrollment by semester</caption>
        <thead><tr><th scope="col">Semester</th><th scope="col">Open sections</th><th scope="col">Enrolled</th></tr></thead>
        <tbody>
        <?php foreach ($data as $row): ?>
            <tr>
                <th scope="row"><?=e($row['semester_Name'])?></th>
                <td><?=e($row['active_Sections'])?></td>
                <td><?=$row['suppressed'] ? 'Withheld (<5)' : e($row['registered'])?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<?php page_end(); ?>
