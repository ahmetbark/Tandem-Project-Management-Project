<?php
require 'bootstrap.php';
$project = require_project($db);
page_top('Progress report', $project);
?>
<p>Add the current task counts, overdue tasks, completed milestones and budget summary here. Read the latest values when the page opens.</p>
<?php page_bottom(); ?>
