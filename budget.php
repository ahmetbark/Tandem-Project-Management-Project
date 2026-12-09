<?php
require 'bootstrap.php';
$project = require_project($db);
page_top('Budget', $project);
?>
<p>Add the budget and expense forms here. Show expenses by category, total spending and the remaining budget in TRY.</p>
<?php page_bottom(); ?>
