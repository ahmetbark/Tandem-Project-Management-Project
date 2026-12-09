<?php
require 'bootstrap.php';
$project = require_project($db);
page_top('Planning and milestones', $project);
?>
<p>Add the project edit form and the milestone list here. Managers will be able to add milestones and update their status.</p>
<?php page_bottom(); ?>
