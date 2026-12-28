<?php
declare(strict_types=1);

require_once __DIR__.'/layout.php';
require_role(['Admin']);
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/admin.php';
require_admin($pdo);

page_start('Add Faculty Section','Admin','admin/master-schedule.php');
?>
<section class="panel">
  <h1>Add Faculty Section</h1>
  <p>This page is not yet configured. Use the master schedule to review existing sections.</p>
  <a class="button" href="<?=e(app_url('admin/master-schedule.php'))?>">Open Master Schedule</a>
</section>
<?php page_end(); ?>
