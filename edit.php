<?php
require __DIR__ . '/includes/bootstrap.php';

$userId = require_login();
$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM tasks WHERE id = ? AND user_id = ?');
$stmt->execute([$id, $userId]);
$task = $stmt->fetch();

if (!$task) {
    set_flash('Task not found.', 'error');
    redirect('index.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    [$data, $errors] = validate_task($_POST);
    $isDone = isset($_POST['is_done']) ? 1 : 0;

    if (!$errors) {
        $stmt = $pdo->prepare(
            'UPDATE tasks SET title = ?, description = ?, priority = ?, due_date = ?, is_done = ?
             WHERE id = ? AND user_id = ?'
        );
        $stmt->execute([$data['title'], $data['description'], $data['priority'], $data['due_date'], $isDone, $id, $userId]);
        set_flash('Task updated.');
        redirect('index.php');
    }
    // Keep the user's input in the form after a validation error
    $task = array_merge($task, $data, ['is_done' => $isDone]);
}

$title = 'Edit task';
require __DIR__ . '/includes/header.php';
?>
<section class="card narrow">
    <h2>Edit task</h2>
    <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
    <form method="post" class="stack">
        <?= csrf_field() ?>
        <label>Title <input type="text" name="title" maxlength="200" required value="<?= e($task['title']) ?>"></label>
        <label>Description <textarea name="description" rows="4"><?= e($task['description']) ?></textarea></label>
        <div class="row">
            <label>Priority
                <select name="priority">
                    <?php foreach (['low', 'medium', 'high'] as $p): ?>
                        <option value="<?= $p ?>" <?= $task['priority'] === $p ? 'selected' : '' ?>><?= ucfirst($p) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Due date <input type="date" name="due_date" value="<?= e($task['due_date']) ?>"></label>
        </div>
        <label class="checkbox"><input type="checkbox" name="is_done" <?= $task['is_done'] ? 'checked' : '' ?>> Mark as completed</label>
        <div class="row">
            <button class="btn btn-primary">Save changes</button>
            <a class="btn btn-ghost" href="index.php">Cancel</a>
        </div>
    </form>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
