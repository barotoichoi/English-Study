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

$_SESSION['word_view_token'] ??= bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'track_word_view') {
    header('Content-Type: application/json; charset=utf-8');
    $submittedToken = $_POST['view_token'] ?? '';
    $language = $_POST['language'] ?? '';
    $wordId = filter_var($_POST['word_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!is_string($submittedToken) || !hash_equals((string)$_SESSION['word_view_token'], $submittedToken)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'invalid_token']);
        exit;
    }
    if (!in_array($language, ['en', 'zh'], true) || $wordId === false) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'invalid_word']);
        exit;
    }
    $wordTable = $language === 'zh' ? 'words_zh' : 'words_en';
    $viewTable = $language === 'zh' ? 'word_daily_views_zh' : 'word_daily_views_en';
    $exists = $pdo->prepare("SELECT 1 FROM $wordTable WHERE id = ?");
    $exists->execute([$wordId]);
    if (!$exists->fetchColumn()) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'word_not_found']);
        exit;
    }
    $viewedOn = (new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d');
    $recordView = $pdo->prepare("INSERT INTO $viewTable (word_id, viewed_on, view_count) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE view_count = view_count + 1");
    $recordView->execute([$wordId, $viewedOn]);
    http_response_code(204);
    exit;
}
$wordViewToken = $_SESSION['word_view_token'];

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
<script src="assets/app.js?v=<?= (int)filemtime(__DIR__ . '/assets/app.js') ?>"></script>
</body>
</html>
