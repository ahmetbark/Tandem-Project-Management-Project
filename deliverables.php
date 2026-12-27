<?php
require 'includes/bootstrap.php';

$project = require_project($db);
$projectId = (int) $project['id'];
$userId = (int) $_SESSION['user_id'];
$manager = is_manager($project);
$choices = ['pending' => 'Pending', 'approved' => 'Approved', 'needs_revision' => 'Needs revision'];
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
$returnUrl = 'deliverables.php?id=' . $projectId;

if (isset($_GET['task'])) {
    $returnUrl .= '&task=' . $filter;

    $query = $db->prepare('SELECT title FROM tasks WHERE id = ? AND project_id = ?');
    $query->execute([$filter, $projectId]);
    $taskName = $query->fetchColumn();

    if ($taskName === false) {
        http_response_code(404);
        exit('Task not found in this project.');
    }
}

$sql = 'SELECT id, title FROM tasks WHERE project_id = ?';
$params = [$projectId];

if (!$manager) {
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
            $error = 'Enter a title up to 150 characters.';
        } elseif ($file && $file['error'] === UPLOAD_ERR_INI_SIZE) {
            $error = 'File size must not exceed 50 MB.';
        } elseif (!$file || $file['error'] !== UPLOAD_ERR_OK) {
            $error = 'Choose a file to upload.';
        } elseif ($file['size'] > 50 * 1024 * 1024) {
            $error = 'File size must not exceed 50 MB.';
        } else {
            $types = [
                'pdf' => ['application/pdf'],
                'jpg' => ['image/jpeg'],
                'jpeg' => ['image/jpeg'],
                'png' => ['image/png'],
                'zip' => ['application/zip', 'application/x-zip-compressed'],
            ];

            $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $mime = mime_content_type($file['tmp_name']);

            if (!isset($types[$extension]) || !in_array($mime, $types[$extension], true)) {
                $error = 'Only PDF, JPG, PNG and ZIP files are allowed.';
            }
        }

        if (!$error) {
            $folder = __DIR__ . '/uploads/deliverables/';

            if (!is_dir($folder) && !mkdir($folder, 0755, true)) {
                $error = 'Upload folder could not be created.';
            }
        }

        if (!$error) {
            $filename = bin2hex(random_bytes(16)) . '.' . $extension;
            $path = 'uploads/deliverables/' . $filename;

            if (move_uploaded_file($file['tmp_name'], __DIR__ . '/' . $path)) {
                $query = $db->prepare('INSERT INTO deliverables
                    (task_id, uploader_id, title, description, file_path, original_filename)
                    VALUES (?, ?, ?, ?, ?, ?)');

                $query->execute([
                    $taskId,
                    $userId,
                    $title,
                    $description,
                    $path,
                    basename($file['name'])
                ]);

                go($returnUrl);
            }

            $error = 'File upload failed.';
        }
    } elseif ($action === 'update_status') {
        if (!$manager) {
            http_response_code(403);
            exit('Only the project manager can review files.');
        }

        $fileId = filter_input(INPUT_POST, 'file_id', FILTER_VALIDATE_INT);
        $status = $_POST['status'] ?? '';

        if (!$fileId || !is_string($status) || !isset($choices[$status])) {
            $error = 'Invalid review information.';
        } else {
            $query = $db->prepare(
                'UPDATE deliverables d
                 JOIN tasks t ON t.id = d.task_id
                 SET d.status = ?
                 WHERE d.id = ? AND t.project_id = ?'
            );

            $query->execute([$status, $fileId, $projectId]);

            go($returnUrl);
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
    <h2>Upload file</h2>

    <?php if ($filter && !$tasks): ?>
        <p>Only the assigned member or the manager can upload to this task.</p>
    <?php elseif (!$tasks): ?>
        <p><?= $manager ? 'Create a task before uploading a file.' : 'You have no assigned tasks.' ?></p>
    <?php else: ?>

        <form method="post" enctype="multipart/form-data">
            <?= form_token() ?>

            <input type="hidden" name="action" value="upload">

            <label>
                Task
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
                File (PDF, JPG, PNG or ZIP, up to 50 MB)
                <input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png,.zip" required>
            </label>

            <button>Upload</button>
        </form>

    <?php endif; ?>
</section>

<section>
    <h2>Project files</h2>

    <?php if ($deliverables): ?>

        <table>
            <tr>
                <th>Title</th>
                <th>Task</th>
                <th>Uploader</th>
                <th>Uploaded</th>
                <th>File</th>
                <th>Status</th>
            </tr>

            <?php foreach ($deliverables as $item): ?>
                <tr>
                    <td>
                        <?= e($item['title']) ?><br>
                        <?= e($item['description']) ?>
                    </td>

                    <td><?= e($item['task_title']) ?></td>
                    <td><?= e($item['uploader_name']) ?></td>
                    <td><?= e($item['uploaded_at']) ?></td>

                    <td>
                        <a href="deliverables.php?id=<?= $projectId ?>&download=<?= (int) $item['id'] ?>">
                            Download
                        </a>
                    </td>

                    <td>
                        <?php if ($manager): ?>

                            <form method="post">
                                <?= form_token() ?>

                                <input type="hidden" name="action" value="update_status">
                                <input type="hidden" name="file_id" value="<?= (int) $item['id'] ?>">

                                <select name="status" aria-label="Status for <?= e($item['title']) ?>">
                                    <?php foreach ($choices as $value => $label): ?>
                                        <option value="<?= $value ?>" <?= $item['status'] === $value ? 'selected' : '' ?>>
                                            <?= $label ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>

                                <button>Update</button>
                            </form>

                        <?php else: ?>

                            <?= $choices[$item['status']] ?>

                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>

        </table>

    <?php else: ?>

        <p>No files yet.</p>

    <?php endif; ?>
</section>

<?php page_bottom(); ?>
