<?php
require 'bootstrap.php';

$project = require_project($db);
$projectId = (int) $project['id'];
$userId = (int) $_SESSION['user_id'];
$error = '';

if (isset($_GET['download'])) {

    $fileId = filter_var($_GET['download'], FILTER_VALIDATE_INT);

    $query = $db->prepare(
        'SELECT d.file_path, d.original_filename
         FROM deliverables d
         JOIN tasks t ON t.id = d.task_id
         WHERE d.id = ? AND t.project_id = ?'
    );

    $query->execute([$fileId, $projectId]);
    $file = $query->fetch();

    if (!$file) {
        http_response_code(404);
        exit('File not found.');
    }

    $filePath = __DIR__ . '/' . $file['file_path'];

    if (!is_file($filePath)) {
        http_response_code(404);
        exit('File is missing.');
    }

    $filename = basename($file['original_filename']);

    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' .
        str_replace('"', '', $filename) . '"');
    header('Content-Length: ' . filesize($filePath));

    readfile($filePath);
    exit;
}

$filter = filter_input(INPUT_GET, 'task', FILTER_VALIDATE_INT);
if (isset($_GET['task'])) {
    $query = $db->prepare('SELECT title FROM tasks WHERE id = ? AND project_id = ?');
    $query->execute([$filter, $projectId]);
    $taskName = $query->fetchColumn();
    if ($taskName === false) {
        http_response_code(404);
        exit('Task not found in this project.');
    }
}

// The same task list controls the form and the upload permission.
$sql = 'SELECT id, title FROM tasks WHERE project_id = ?';
$params = [$projectId];
if (!is_manager($project)) {
    $sql .= ' AND assignee_id = ?';
    $params[] = $userId;
}
if ($filter) {
    $sql .= ' AND id = ?';
    $params[] = $filter;
}
$query = $db->prepare($sql . ' ORDER BY title');
$query->execute($params);
$tasks = $query->fetchAll(PDO::FETCH_KEY_PAIR);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    check_form_token();

    $action = $_POST['action'] ?? '';

    if ($action === 'upload') {
        $taskId = filter_input(INPUT_POST, 'task_id', FILTER_VALIDATE_INT);
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $file = $_FILES['file'] ?? null;

        if (!isset($tasks[$taskId])) {
            http_response_code(403);
            exit('You cannot upload files for this task.');
        }

        if ($title === '' || strlen($title) > 150) {
            $error = 'Please enter valid information.';
        } elseif (!$file || $file['error'] !== UPLOAD_ERR_OK) {
            $error = 'Please select a valid file.';
        } elseif ($file['size'] > 5 * 1024 * 1024) {
            $error = 'File size must not exceed 5 MB.';
        } else {
            // Check both the file extension and the actual content.
            $types = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg',
                      'jpeg' => 'image/jpeg', 'png' => 'image/png'];
            $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $mime = mime_content_type($file['tmp_name']);
            if (!isset($types[$extension]) || $mime !== $types[$extension]) {
                $error = 'Only PDF, JPG and PNG files are allowed.';
            }
        }

        if (!$error) {
            $folder = __DIR__ . '/uploads/deliverables/';
            if (!is_dir($folder) && !mkdir($folder, 0755, true)) {
                $error = 'Upload folder could not be created.';
            }
        }

        if (!$error) {
            // Store the file under a unique name and keep its original name for downloads.
            $filename = bin2hex(random_bytes(16)) . '.' . $extension;
            $path = 'uploads/deliverables/' . $filename;
            if (move_uploaded_file($file['tmp_name'], __DIR__ . '/' . $path)) {
                $query = $db->prepare('INSERT INTO deliverables
                    (task_id, uploader_id, title, description, file_path, original_filename)
                    VALUES (?, ?, ?, ?, ?, ?)');
                $query->execute([$taskId, $userId, $title, $description, $path, basename($file['name'])]);
                go('deliverables.php?id=' . $projectId . ($filter ? '&task=' . $filter : ''));
            }
            $error = 'File upload failed.';
        }
    }
    elseif ($action === 'update_status') {

        if (!is_manager($project)) {
            http_response_code(403);
            exit('Only the project manager can review files.');
        }

        $fileId = filter_input(INPUT_POST, 'file_id', FILTER_VALIDATE_INT);
        $status = $_POST['status'] ?? '';
        $allowed = ['pending', 'approved', 'needs_revision'];
        if (!$fileId || !in_array($status, $allowed, true)) {
            $error = 'Invalid review information.';
        } else {

            $query = $db->prepare(
                'UPDATE deliverables d
                 JOIN tasks t ON t.id = d.task_id
                 SET d.status = ?
                 WHERE d.id = ? AND t.project_id = ?'
            );

            $query->execute([
                $status,
                $fileId,
                $projectId
            ]);

            go('deliverables.php?id=' . $projectId . ($filter ? '&task=' . $filter : ''));
        }
    }
}

$query = $db->prepare(
    'SELECT d.*, t.title AS task_title, u.name AS uploader_name
     FROM deliverables d
     JOIN tasks t ON t.id = d.task_id
     JOIN users u ON u.id = d.uploader_id
     WHERE t.project_id = ?
     ORDER BY d.uploaded_at DESC'
);

$query->execute([$projectId]);
$deliverables = [];
foreach ($query as $row) {
    if (!$filter || $row['task_id'] == $filter) {
        $deliverables[] = $row;
    }
}

page_top('Deliverables', $project);
?>

<?php if ($error): ?>
    <p role="alert"><?= e($error) ?></p>
<?php endif; ?>

<?php if ($filter): ?>
    <p>Task: <strong><?= e($taskName) ?></strong></p>
    <a href="deliverables.php?id=<?= $projectId ?>">View all project files</a>
<?php endif; ?>
<section>
    <h2>Upload a Deliverable</h2>

    <?php if ($filter && !$tasks): ?>
        <p>Only the assigned member or the manager can upload to this task.</p>
    <?php elseif (!$tasks): ?>
        <p><?= is_manager($project) ? 'Create a task before uploading a file.' : 'You have no assigned tasks.' ?></p>
    <?php else: ?>
    <form method="post" enctype="multipart/form-data">

        <?= form_token() ?>

        <input type="hidden" name="action" value="upload">

        <label>
            Select Task
            <select name="task_id" required>
                <option value="">Choose a task</option>

                <?php foreach ($tasks as $id => $taskTitle): ?>
                    <option value="<?= (int) $id ?>" <?= $filter ? 'selected' : '' ?>>
                        <?= e($taskTitle) ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </label>

        <label>
            Title
            <input type="text" name="title" maxlength="150" required>
        </label>

        <label>
            Description
            <textarea name="description" rows="3"></textarea>
        </label>

        <label>
            Select File (PDF, JPG or PNG - Maximum 5 MB)
            <input
                type="file"
                name="file"
                accept=".pdf,.jpg,.jpeg,.png"
                required
            >
        </label>

        <button type="submit">Upload File</button>

    </form>
    <?php endif; ?>
</section>

<section>
    <h2>Project Files</h2>

    <?php if ($deliverables): ?>

        <table border="1">
            <tr>
                <th>Title</th>
                <th>Task</th>
                <th>Uploader</th>
                <th>Upload Date</th>
                <th>File</th>
                <th>Status</th>

                <?php if (is_manager($project)): ?>
                    <th>Review</th>
                <?php endif; ?>
            </tr>

            <?php foreach ($deliverables as $item): ?>

                <tr>
                    <td><?= e($item['title']) ?><br><?= e($item['description']) ?></td>
                    <td><?= e($item['task_title']) ?></td>
                    <td><?= e($item['uploader_name']) ?></td>
                    <td><?= e($item['uploaded_at']) ?></td>

                    <td>
                        <a href="deliverables.php?id=<?= $projectId ?>&download=<?= (int) $item['id'] ?>">
                            Download
                        </a>
                    </td>

                    <td><?= e(ucwords(str_replace('_', ' ', $item['status']))) ?></td>

                    <?php if (is_manager($project)): ?>
                        <td>
                            <form method="post">

                                <?= form_token() ?>

                                <input
                                    type="hidden"
                                    name="action"
                                    value="update_status"
                                >

                                <input
                                    type="hidden"
                                    name="file_id"
                                    value="<?= (int) $item['id'] ?>"
                                >

                                <select name="status">
                                    <option value="pending"
                                        <?= $item['status'] === 'pending' ? 'selected' : '' ?>>
                                        Pending
                                    </option>

                                    <option value="approved"
                                        <?= $item['status'] === 'approved' ? 'selected' : '' ?>>
                                        Approved
                                    </option>

                                    <option value="needs_revision"
                                        <?= $item['status'] === 'needs_revision' ? 'selected' : '' ?>>
                                        Needs Revision
                                    </option>
                                </select>

                                <button type="submit">Update</button>

                            </form>
                        </td>
                    <?php endif; ?>

                </tr>

            <?php endforeach; ?>

        </table>

    <?php else: ?>

        <p>No files have been uploaded yet.</p>

    <?php endif; ?>

</section>

<?php page_bottom(); ?>

