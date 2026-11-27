<?php
require __DIR__ . '/includes/bootstrap.php';

$userId = require_login();
$errors = [];

// ---- Handle actions (create / toggle / delete) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $taskId = (int) ($_POST['id'] ?? 0);

    switch ($action) {
        case 'create':
            [$data, $errors] = validate_task($_POST);
            if (!$errors) {
                $stmt = $pdo->prepare(
                    'INSERT INTO tasks (user_id, title, description, priority, due_date) VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->execute([$userId, $data['title'], $data['description'], $data['priority'], $data['due_date']]);
                set_flash('Task added.');
                redirect('index.php');
            }
            break;

        case 'toggle':
            // user_id in the WHERE clause stops users from changing other people's tasks
            $stmt = $pdo->prepare('UPDATE tasks SET is_done = 1 - is_done WHERE id = ? AND user_id = ?');
            $stmt->execute([$taskId, $userId]);
            redirect('index.php?' . http_build_query(array_intersect_key($_GET, array_flip(['q', 'status', 'priority']))));

        case 'delete':
            $stmt = $pdo->prepare('DELETE FROM tasks WHERE id = ? AND user_id = ?');
            $stmt->execute([$taskId, $userId]);
            set_flash($stmt->rowCount() ? 'Task deleted.' : 'Task not found.', $stmt->rowCount() ? 'success' : 'error');
            redirect('index.php');
    }
}

// ---- Filters ----
$q = trim((string) ($_GET['q'] ?? ''));
$status = in_array($_GET['status'] ?? '', ['open', 'done'], true) ? $_GET['status'] : 'all';
$priority = in_array($_GET['priority'] ?? '', ['low', 'medium', 'high'], true) ? $_GET['priority'] : 'all';

$where = ['user_id = :uid'];
$params = [':uid' => $userId];

if ($q !== '') {
    $where[] = '(title LIKE :q1 OR description LIKE :q2)';
    $params[':q1'] = $params[':q2'] = '%' . $q . '%';
}
if ($status !== 'all') {
    $where[] = 'is_done = :done';
    $params[':done'] = $status === 'done' ? 1 : 0;
}
if ($priority !== 'all') {
    $where[] = 'priority = :priority';
    $params[':priority'] = $priority;
}

$sql = 'SELECT * FROM tasks WHERE ' . implode(' AND ', $where) . "
        ORDER BY is_done ASC,
                 FIELD(priority, 'high', 'medium', 'low'),
                 due_date IS NULL, due_date ASC,
                 created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tasks = $stmt->fetchAll();

// ---- Stats ----
$stmt = $pdo->prepare(
    'SELECT COUNT(*) AS total,
            COALESCE(SUM(is_done), 0) AS done,
            COALESCE(SUM(is_done = 0 AND due_date < CURDATE()), 0) AS overdue
     FROM tasks WHERE user_id = ?'
);
$stmt->execute([$userId]);
$stats = $stmt->fetch();

$today = date('Y-m-d');
$title = 'My tasks';
require __DIR__ . '/includes/header.php';
?>
<section class="stats">
    <div class="stat"><span><?= (int) $stats['total'] ?></span>Total</div>
    <div class="stat"><span><?= (int) $stats['total'] - (int) $stats['done'] ?></span>Open</div>
    <div class="stat"><span><?= (int) $stats['done'] ?></span>Completed</div>
    <div class="stat stat-warn"><span><?= (int) $stats['overdue'] ?></span>Overdue</div>
</section>

<section class="card">
    <h2>Add a task</h2>
    <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
    <form method="post" class="task-form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <input type="text" name="title" placeholder="What needs to be done?" maxlength="200" required
               value="<?= e($_POST['title'] ?? '') ?>">
        <select name="priority">
            <option value="low">Low</option>
            <option value="medium" selected>Medium</option>
            <option value="high">High</option>
        </select>
        <input type="date" name="due_date">
        <button class="btn btn-primary">Add</button>
        <textarea name="description" rows="2" placeholder="Details (optional)"><?= e($_POST['description'] ?? '') ?></textarea>
    </form>
</section>

<section class="card">
    <form method="get" class="filters">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search tasks…">
        <select name="status">
            <?php foreach (['all' => 'All statuses', 'open' => 'Open', 'done' => 'Completed'] as $val => $label): ?>
                <option value="<?= $val ?>" <?= $status === $val ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
        </select>
        <select name="priority">
            <?php foreach (['all' => 'All priorities', 'high' => 'High', 'medium' => 'Medium', 'low' => 'Low'] as $val => $label): ?>
                <option value="<?= $val ?>" <?= $priority === $val ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn">Filter</button>
        <?php if ($q !== '' || $status !== 'all' || $priority !== 'all'): ?>
            <a href="index.php" class="btn btn-ghost">Clear</a>
        <?php endif; ?>
    </form>

    <?php if (!$tasks): ?>
        <p class="empty">No tasks found. <?= $q === '' ? 'Add your first one above!' : 'Try a different search.' ?></p>
    <?php else: ?>
        <ul class="tasks">
            <?php foreach ($tasks as $task):
                $overdue = !$task['is_done'] && $task['due_date'] && $task['due_date'] < $today; ?>
                <li class="task <?= $task['is_done'] ? 'is-done' : '' ?>">
                    <form method="post" class="inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="toggle">
                        <input type="hidden" name="id" value="<?= (int) $task['id'] ?>">
                        <button class="check" title="Toggle complete"><?= $task['is_done'] ? '✔' : '' ?></button>
                    </form>
                    <div class="task-body">
                        <strong><?= e($task['title']) ?></strong>
                        <?php if ($task['description']): ?><p><?= nl2br(e($task['description'])) ?></p><?php endif; ?>
                        <div class="meta">
                            <span class="badge badge-<?= e($task['priority']) ?>"><?= e(ucfirst($task['priority'])) ?></span>
                            <?php if ($task['due_date']): ?>
                                <span class="<?= $overdue ? 'overdue' : '' ?>">📅 <?= e(date('M j, Y', strtotime($task['due_date']))) ?><?= $overdue ? ' · Overdue' : '' ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="task-actions">
                        <a class="btn btn-ghost" href="edit.php?id=<?= (int) $task['id'] ?>">Edit</a>
                        <form method="post" class="inline" onsubmit="return confirm('Delete this task?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $task['id'] ?>">
                            <button class="btn btn-danger">Delete</button>
                        </form>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
