<?php
require 'includes/bootstrap.php';
$project = require_project($db);
$projectId = (int) $project['id'];
$manager = is_manager($project);
$categories = ['Equipment', 'Travel', 'Software', 'Services', 'Other'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_form_token();
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['expense_id'] ?? 0);
    $amount = trim($_POST['amount'] ?? '');
    $validAmount = preg_match('/^[0-9]{1,8}(\.[0-9]{1,2})?$/D', $amount);

    if (!$manager && $action !== 'add') {
        http_response_code(403);
        exit('Only managers can change existing records.');
    }

    if ($action === 'delete') {
        $query = $db->prepare('DELETE FROM expenses WHERE project_id = ? AND id = ?');
        $query->execute([$projectId, $id]);
    } elseif ($action === 'budget' && $validAmount) {
        $query = $db->prepare('UPDATE projects SET total_budget = ? WHERE id = ?');
        $query->execute([$amount, $projectId]);
    } elseif ($action === 'add' || $action === 'edit') {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $category = $_POST['category'] ?? '';
        $date = $_POST['expense_date'] ?? '';
        if (!$validAmount || $amount <= 0 || !valid_date($date) || !in_array($category, $categories, true)
            || $title === '' || strlen($title) > 150 || strlen($description) > 5000) {
            $error = 'Check the title, amount, date and category.';
        } elseif ($action === 'add') {
            $query = $db->prepare('INSERT INTO expenses
                (title, amount, expense_date, category, description, project_id, recorded_by)
                VALUES (?, ?, ?, ?, ?, ?, ?)');
            $query->execute([$title, $amount, $date, $category, $description, $projectId, $_SESSION['user_id']]);
        } else {
            $query = $db->prepare('UPDATE expenses SET title=?, amount=?, expense_date=?, category=?, description=?
                                   WHERE project_id=? AND id=?');
            $query->execute([$title, $amount, $date, $category, $description, $projectId, $id]);
        }
    } else {
        $error = 'Enter a valid budget in TRY.';
    }
    if (!$error) {
        go('budget.php?id=' . $projectId);
    }
}

$query = $db->prepare('SELECT e.*, u.name FROM expenses e JOIN users u ON u.id = e.recorded_by
                       WHERE project_id = ? ORDER BY expense_date DESC, e.id DESC');
$query->execute([$projectId]);
$expenses = $query->fetchAll();
$edit = null;
$visibleExpenses = [];
$filter = $_GET['category'] ?? '';
foreach ($expenses as $row) {
    if ($manager && $row['id'] == ($_GET['edit'] ?? 0)) {
        $edit = $row;
    }
    if (!$filter || $filter === $row['category']) {
        $visibleExpenses[] = $row;
    }
}
page_top('Budget & expenses', $project);
$spent = total_spent($db, $projectId);
$remaining = round($project['total_budget'] - $spent, 2);
?>
<p>Spent <?= number_format($spent, 2) ?> of <?= number_format($project['total_budget'], 2) ?> TRY</p>
<strong>Remaining budget: <?= number_format($remaining, 2) ?> TRY</strong>
<?php if ($remaining < 0): ?>
    <p class="over-budget" role="alert">Budget exceeded by <?= number_format(-$remaining, 2) ?> TRY</p>
<?php endif; ?>
<?php if ($error): ?><p role="alert"><?= e($error) ?></p><?php endif; ?>
<?php if ($manager): ?>
<form method="post">
    <?= form_token() ?>
    <label>Project budget (TRY)
        <input type="number" name="amount" min="0" max="99999999.99" step="0.01" value="<?= $project['total_budget'] ?>" required>
    </label>
    <button name="action" value="budget">Set budget</button>
</form>
<?php endif; ?>
<section id="entry">
    <h2><?= $edit ? 'Edit expense' : 'New expense' ?></h2>
    <form method="post">
        <?= form_token() ?>
        <input type="hidden" name="expense_id" value="<?= $edit['id'] ?? 0 ?>">
        <label>Title <input name="title" maxlength="150" value="<?= e($edit['title'] ?? '') ?>" required></label>
        <label>Amount (TRY) <input type="number" name="amount" min="0.01" max="99999999.99" step="0.01" value="<?= $edit['amount'] ?? '' ?>" required></label>
        <label>Date <input type="date" name="expense_date" value="<?= $edit['expense_date'] ?? date('Y-m-d') ?>" required></label>
        <label>Category
            <select name="category">
                <?php foreach ($categories as $category): ?>
                    <option <?= ($edit['category'] ?? '') === $category ? 'selected' : '' ?>><?= $category ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Description <textarea name="description" maxlength="5000"><?= e($edit['description'] ?? '') ?></textarea></label>
        <button name="action" value="<?= $edit ? 'edit' : 'add' ?>">Save expense</button>
        <?php if ($edit): ?><a href="budget.php?id=<?= $projectId ?>">Cancel</a><?php endif; ?>
    </form>
</section>
<section id="expenses">
    <h2>Expenses</h2>
    <form method="get" action="#expenses" class="filters">
        <input type="hidden" name="id" value="<?= $projectId ?>">
        <select name="category" aria-label="Category">
            <option value="">All categories</option>
            <?php foreach ($categories as $category): ?>
                <option <?= $filter === $category ? 'selected' : '' ?>><?= $category ?></option>
            <?php endforeach; ?>
        </select>
        <button>Filter</button>
    </form>
    <table>
        <tr><th>Date</th><th>Expense</th><th>Category</th><th>TRY</th><th>Added by</th><?php if ($manager): ?><th>Actions</th><?php endif; ?></tr>
        <?php foreach ($visibleExpenses as $row): ?>
            <tr>
                <td><?= $row['expense_date'] ?></td>
                <td><?= e($row['title']) ?><br><?= e($row['description']) ?></td>
                <td><?= e($row['category']) ?></td>
                <td><?= number_format($row['amount'], 2) ?></td>
                <td><?= e($row['name']) ?></td>
                <?php if ($manager): ?>
                <td>
                    <a href="?id=<?= $projectId ?>&edit=<?= $row['id'] ?>#entry">Edit</a>
                    <form method="post" onsubmit="return confirm('Delete this expense?')">
                        <?= form_token() ?>
                        <input type="hidden" name="expense_id" value="<?= $row['id'] ?>">
                        <button class="danger" name="action" value="delete">Delete</button>
                    </form>
                </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
    </table>
    <?php if (!$visibleExpenses): ?><p><?= $expenses ? 'No expenses in this category.' : 'No expenses yet.' ?></p><?php endif; ?>
</section>
<?php page_bottom(); ?>
