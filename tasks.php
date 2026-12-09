<?php
require 'bootstrap.php';
$project = require_project($db);
page_top('Tasks', $project);
?>
<p>Add the task table, member and status filters, and the task form here. Members will be able to update their assigned tasks.</p>
<?php page_bottom(); ?>
