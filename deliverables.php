<?php
require 'bootstrap.php';
$project = require_project($db);
page_top('Deliverables', $project);
?>
<p>Add task attachments here. Project members will upload PDF, JPG or PNG files up to 5 MB, and the manager will review them.</p>
<?php page_bottom(); ?>
