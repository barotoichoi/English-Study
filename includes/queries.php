<?php
$logged = isset($_SESSION['uid']);
$view = $_GET['view'] ?? 'home';
if (!$logged && $view === 'account') $view = 'home';
$query = trim($_GET['q'] ?? '');
$topic = trim($_GET['topic'] ?? '');
$pageSize = 30;
$page = max(1, (int)($_GET['page'] ?? 1));
$totalPages = 1;
$totalWords = 0;
$lang = ($_SESSION['guest_lang'] ?? 'en') === 'zh' ? 'zh' : 'en';
$learned = 0;
$isAdmin = false;

if ($logged) {
    $userQuery = $pdo->prepare('SELECT learn_lang, role FROM users WHERE id = ?');
    $userQuery->execute([$_SESSION['uid']]);
    $currentUser = $userQuery->fetch();
    $lang = ($currentUser['learn_lang'] ?? 'en') === 'zh' ? 'zh' : 'en';
    $isAdmin = ($currentUser['role'] ?? 'user') === 'admin';
}

if ($view === 'admin' && !$isAdmin) $view = 'home';

$wordTable = $lang === 'zh' ? 'words_zh' : 'words_en';
$learnedTable = $lang === 'zh' ? 'learned_words_zh' : 'learned_words_en';
if ($lang === 'zh') {
    $selectedColumns = 'w.id, NULL AS english, w.vietnamese, w.chinese, w.pinyin, w.topic, NULL AS example_en, NULL AS example_vi, w.example_zh';
    $searchColumns = ['w.chinese', 'w.pinyin', 'w.vietnamese'];
} else {
    $selectedColumns = 'w.id, w.english, w.vietnamese, NULL AS chinese, NULL AS pinyin, w.topic, w.example_en, w.example_vi, NULL AS example_zh';
    $searchColumns = ['w.english', 'w.vietnamese'];
}

if ($logged) {
    $learnedQuery = $pdo->prepare("SELECT COUNT(*) FROM $learnedTable WHERE user_id = ?");
    $learnedQuery->execute([$_SESSION['uid']]);
    $learned = (int)$learnedQuery->fetchColumn();
}

$topics = $pdo->query("SELECT DISTINCT topic FROM $wordTable ORDER BY topic")->fetchAll(PDO::FETCH_COLUMN);
$catalogCount = (int)$pdo->query("SELECT COUNT(*) FROM $wordTable")->fetchColumn();
$args = [];
if ($logged) {
    $sql = "SELECT $selectedColumns, (lw.word_id IS NOT NULL) AS learned FROM $wordTable w LEFT JOIN $learnedTable lw ON lw.word_id = w.id AND lw.user_id = ?";
    $args[] = $_SESSION['uid'];
    $sql .= $view === 'learned' ? ' WHERE lw.word_id IS NOT NULL' : ' WHERE 1 = 1';
} else {
    $sql = "SELECT $selectedColumns, 0 AS learned FROM $wordTable w WHERE 1 = 1";
    if ($view === 'learned') $sql .= ' AND 1 = 0';
}

if ($topic !== '') {
    $sql .= ' AND w.topic = ?';
    $args[] = $topic;
}
if ($query !== '') {
    $sql .= ' AND (' . implode(' OR ', array_map(static fn($column) => "$column LIKE ?", $searchColumns)) . ')';
    $pattern = "%$query%";
    foreach ($searchColumns as $_) $args[] = $pattern;
}

$countQuery = $pdo->prepare('SELECT COUNT(*) ' . substr($sql, strpos($sql, ' FROM ') + 1));
$countQuery->execute($args);
$totalWords = (int)$countQuery->fetchColumn();
$totalPages = max(1, (int)ceil($totalWords / $pageSize));
$page = min($page, $totalPages);
$offset = ($page - 1) * $pageSize;
$sql .= ' ORDER BY w.id LIMIT ' . $pageSize . ' OFFSET ' . $offset;
$wordQuery = $pdo->prepare($sql);
$wordQuery->execute($args);
$words = $wordQuery->fetchAll();
$structures = $pdo->query('SELECT * FROM structures ORDER BY id')->fetchAll();
?>
