<?php
require __DIR__ . '/includes/bootstrap.php';

if (current_user_id() !== null) {
    redirect('index.php');
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    $stmt = $pdo->prepare('SELECT id, name, password_hash FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['user_name'] = $user['name'];
        redirect('index.php');
    }
    $error = 'Invalid email or password.';
}

$title = 'Log in';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-card">
    <h1>Welcome back</h1>
    <p class="muted">Log in to manage your tasks.</p>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="stack">
        <?= csrf_field() ?>
        <label>Email <input type="email" name="email" value="<?= e($email) ?>" required autofocus></label>
        <label>Password <input type="password" name="password" required></label>
        <button class="btn btn-primary">Log in</button>
    </form>
    <p class="muted">No account? <a href="register.php">Create one</a></p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
