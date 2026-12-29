<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/database.php';

$error = '';
try {
    $pdo = db();
} catch (Throwable $e) {
    http_response_code(500);
    require __DIR__ . '/pages/database-error.php';
    exit;
}

require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/admin-actions.php';
require __DIR__ . '/includes/queries.php';
$authAction = $_POST['action'] ?? '';
$showAuth = !$logged && (
    isset($_GET['auth']) ||
    in_array($authAction, ['login', 'register', 'find_account'], true)
);
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="theme-color" content="#f7f5ff">
    <title>lingo.lab — học ngôn ngữ theo cách của bạn</title>
    <link rel="stylesheet" href="assets/style.css?v=<?= (int)filemtime(__DIR__ . '/assets/style.css') ?>">
</head>
<body>
<?php if ($showAuth): ?>
    <?php require __DIR__ . '/pages/login.php'; ?>
<?php else: ?>
    <?php require __DIR__ . '/pages/dashboard.php'; ?>
<?php endif; ?>
<script src="assets/app.js"></script>
</body>
</html>
