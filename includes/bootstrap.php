<?php
declare(strict_types=1);

session_start();

$configFile = __DIR__ . '/../config.php';
if (!file_exists($configFile)) {
    exit('Missing config.php. Copy config.sample.php to config.php and add your database settings.');
}
$config = require $configFile;

try {
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $config['db_host'], $config['db_port'], $config['db_name']),
        $config['db_user'],
        $config['db_pass'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $ex) {
    error_log($ex->getMessage());
    exit('Database connection failed. Check the settings in config.php.');
}

/** Escape output for HTML. */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function verify_csrf(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(419);
        exit('Invalid or expired form token. Please go back and try again.');
    }
}

function current_user_id(): ?int
{
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
}

function require_login(): int
{
    $id = current_user_id();
    if ($id === null) {
        redirect('login.php');
    }
    return $id;
}

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

function set_flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function get_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

/** Validate task input shared by create and edit. Returns [data, errors]. */
function validate_task(array $input): array
{
    $data = [
        'title'       => trim((string) ($input['title'] ?? '')),
        'description' => trim((string) ($input['description'] ?? '')),
        'priority'    => (string) ($input['priority'] ?? 'medium'),
        'due_date'    => trim((string) ($input['due_date'] ?? '')),
    ];
    $errors = [];

    if ($data['title'] === '' || mb_strlen($data['title']) > 200) {
        $errors[] = 'Title is required and must be 200 characters or less.';
    }
    if (!in_array($data['priority'], ['low', 'medium', 'high'], true)) {
        $errors[] = 'Priority must be low, medium or high.';
    }
    if ($data['due_date'] !== '') {
        $date = DateTime::createFromFormat('Y-m-d', $data['due_date']);
        if (!$date || $date->format('Y-m-d') !== $data['due_date']) {
            $errors[] = 'Due date is not a valid date.';
        }
    } else {
        $data['due_date'] = null;
    }
    if ($data['description'] === '') {
        $data['description'] = null;
    }

    return [$data, $errors];
}
