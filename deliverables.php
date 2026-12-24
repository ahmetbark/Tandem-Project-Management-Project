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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    check_form_token();

    $action = $_POST['action'] ?? '';

    if ($action === 'upload') {

        $taskId = filter_var(
            $_POST['task_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');

        $query = $db->prepare(
            'SELECT id FROM tasks
             WHERE id = ? AND project_id = ?'
        );

        $query->execute([$taskId, $projectId]);

        if (
            !$taskId ||
            !$query->fetch() ||
            $title === '' ||
            strlen($title) > 150
        ) {
            $error = 'Please enter valid information.';
        } elseif (
            !isset($_FILES['file']) ||
            $_FILES['file']['error'] !== UPLOAD_ERR_OK
        ) {
            $error = 'Please select a valid file.';
        } else {

            $uploadedFile = $_FILES['file'];

            if ($uploadedFile['size'] > 5 * 1024 * 1024) {
                $error = 'File size must not exceed 5 MB.';
            } else {

                $extension = strtolower(
                    pathinfo($uploadedFile['name'], PATHINFO_EXTENSION)
                );

                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mimeType = finfo_file($finfo, $uploadedFile['tmp_name']);

                $allowedTypes = [
                    'pdf' => 'application/pdf',
                    'jpg' => 'image/jpeg',
                    'jpeg' => 'image/jpeg',
                    'png' => 'image/png'
                ];

                if (
                    !isset($allowedTypes[$extension]) ||
                    $allowedTypes[$extension] !== $mimeType
                ) {
                    $error = 'Only PDF, JPG and PNG files are allowed.';
                } else {

                    $uploadDirectory = __DIR__ . '/uploads/deliverables/';

                    if (
                        !is_dir($uploadDirectory) &&
                        !mkdir($uploadDirectory, 0755, true)
                    ) {
                        $error = 'Upload folder could not be created.';
                    } else {

                        $newFilename = bin2hex(random_bytes(16))
                            . '.' . $extension;

                        $relativePath = 'uploads/deliverables/' . $newFilename;

                        if (
                            move_uploaded_file(
                                $uploadedFile['tmp_name'],
                                __DIR__ . '/' . $relativePath
                            )
                        ) {

                            $query = $db->prepare(
                                'INSERT INTO deliverables
                                 (task_id, uploader_id, title, description,
                                  file_path, original_filename)
                                 VALUES (?, ?, ?, ?, ?, ?)'
                            );

                            $query->execute([
                                $taskId,
                                $userId,
                                $title,
                                $description,
                                $relativePath,
                                basename($uploadedFile['name'])
                            ]);

                            go('deliverables.php?id=' . $projectId);

                        } else {
                            $error = 'File upload failed.';
                        }
                    }
                }
            }
        }
    }

    elseif ($action === 'update_status') {

        if (!is_manager($project)) {
            http_response_code(403);
            exit('Only the project manager can review files.');
        }

        $fileId = filter_var(
            $_POST['file_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        $status = $_POST['status'] ?? '';

        if (
            !$fileId ||
            !in_array(
                $status,
                ['pending', 'approved', 'needs_revision'],
                true
            )
        ) {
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

            go('deliverables.php?id=' . $projectId);
        }
    }
}

$query = $db->prepare(
    'SELECT id, title FROM tasks
     WHERE project_id = ?
     ORDER BY title'
);

$query->execute([$projectId]);
$tasks = $query->fetchAll();

$query = $db->prepare(
    'SELECT d.*, t.title AS task_title, u.name AS uploader_name
     FROM deliverables d
     JOIN tasks t ON t.id = d.task_id
     JOIN users u ON u.id = d.uploader_id
     WHERE t.project_id = ?
     ORDER BY d.uploaded_at DESC'
);

$query->execute([$projectId]);
$deliverables = $query->fetchAll();

page_top('Deliverables', $project);
?>

<?php if ($error): ?>
    <p role="alert"><?= e($error) ?></p>
<?php endif; ?>

<section>
    <h2>Upload a Deliverable</h2>

    <form method="post" enctype="multipart/form-data">

        <?= form_token() ?>

        <input type="hidden" name="action" value="upload">

        <label>
            Select Task
            <select name="task_id" required>
                <option value="">Choose a task</option>

                <?php foreach ($tasks as $task): ?>
                    <option value="<?= (int) $task['id'] ?>">
                        <?= e($task['title']) ?>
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

